<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Policies\BookingPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\BookingApprovalRepository;
use App\Repositories\BookingRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\ResourceSupervisorRepository;
use App\Repositories\ResourceTypeRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use App\Support\BookingStatus;
use App\Support\SearchCriteria;
use App\Support\Transaction;
use App\Validators\BookingValidator;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

final class BookingService implements ServiceInterface
{
    public function __construct(
        private readonly BookingRepository $bookingRepository,
        private readonly ResourceRepositoryInterface $resourceRepository,
        private readonly ResourceTypeRepositoryInterface $resourceTypeRepository,
        private readonly TimeSlotRepository $timeSlotRepository,
        private readonly BookingValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly BookingPolicy $bookingPolicy,
        private readonly Transaction $transaction,
        private readonly BookingApprovalRepository $approvalRepository,
        private readonly ResourceSupervisorRepository $resourceSupervisorRepository,
        private readonly ?EventDispatcher $eventDispatcher = null
    ) {
    }

    /**
     * Execute a booking use case.
     *
     * @param array<string, mixed> $input Service input.
     * @return Result Service result.
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || trim($action) === '') {
            throw new InvalidArgumentException(
                'Booking service action is required.'
            );
        }

        return match (strtolower(trim($action))) {
            'create' => $this->createBooking($input),
            'update' => $this->updateBooking($input),
            'cancel' => $this->cancelBooking($input),
            'get' => $this->getBooking($input),
            'user_list' => $this->getUserBookings($input),
            'search' => $this->searchBookings($input),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported booking service action: %s',
                    $action
                )
            ),
        };
    }

    /**
     * Create a booking and initialize its approval state atomically.
     *
     * Resources requiring approval receive a pending booking and one
     * approval assigned to the lowest-ID supervisor assigned to the resource.
     * Other resources receive an approved booking without an approval record.
     *
     * @param array<string, mixed> $input Booking creation input.
     * @return Result Created booking result.
     */
    public function createBooking(array $input): Result
    {
        $data = [
            'resource_id' => $input['resource_id'] ?? null,
            'time_slot_id' => $input['time_slot_id'] ?? null,
            'booking_date' => $input['booking_date'] ?? null,
            'purpose' => $input['purpose'] ?? null,
        ];

        $this->validator->validateCreate($data);

        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $resourceId = (int) $data['resource_id'];
        $timeSlotId = (int) $data['time_slot_id'];
        $bookingDate = trim((string) $data['booking_date']);
        $purpose = trim((string) $data['purpose']);

        return $this->transaction->run(
            function () use (
                $userId,
                $resourceId,
                $timeSlotId,
                $bookingDate,
                $purpose
            ): Result {
                $this->bookingRepository->lockUserForBooking($userId);

                $this->bookingRepository->lockResourceAndTimeSlot(
                    $resourceId,
                    $timeSlotId
                );

                $resource = $this->resourceRepository->findById(
                    $resourceId
                );

                if ($resource === null) {
                    return Result::failure(
                        'Resource not found.',
                        'INVALID_RESOURCE'
                    );
                }

                $resourceType = $this->resourceTypeRepository->findById(
                    $resource->getResourceTypeId()
                );

                if ($resourceType === null) {
                    return Result::failure(
                        'Resource type not found.',
                        'INVALID_RESOURCE_TYPE'
                    );
                }

                if (!$resourceType->isActive()) {
                    return Result::failure(
                        'Resource type is not available.',
                        'RESOURCE_TYPE_INACTIVE'
                    );
                }

                $timeSlot = $this->timeSlotRepository->findById(
                    $timeSlotId
                );

                if ($timeSlot === null) {
                    return Result::failure(
                        'Time slot not found.',
                        'INVALID_TIME_SLOT'
                    );
                }

                if ($timeSlot->getSlotDate() !== $bookingDate) {
                    return Result::failure(
                        'Time slot does not belong to the booking date.',
                        'INVALID_TIME_SLOT'
                    );
                }

                if (!$timeSlot->isActive()) {
                    return Result::failure(
                        'Time slot is not available.',
                        'TIME_SLOT_INACTIVE'
                    );
                }

                $this->policyEngine->enforce(
                    $this->bookingPolicy,
                    [
                        'user_id' => $userId,
                        'action' => 'create',
                        'resource_type' => 'booking',
                        'resource_id' => $resourceId,
                        'attributes' => [
                            'resource' => $resource,
                            'resource_type' => $resourceType,
                            'time_slot' => $timeSlot,
                            'resource_id' => $resourceId,
                            'time_slot_id' => $timeSlotId,
                            'booking_date' => $bookingDate,
                        ],
                    ]
                );

                if (
                    $this->bookingRepository->hasActiveConflict(
                        $resourceId,
                        $timeSlotId
                    )
                ) {
                    return Result::failure(
                        'Resource is already booked for this time slot.',
                        'BOOKING_CONFLICT'
                    );
                }

                $requiresApproval = $resourceType->requiresApproval();
                $supervisorId = null;

                if ($requiresApproval) {
                    $supervisorId =
                        $this->resourceSupervisorRepository
                            ->findLowestSupervisorIdForResource(
                                $resourceId
                            );

                    if ($supervisorId === null) {
                        return Result::failure(
                            'No supervisor is assigned to approve bookings for this resource.',
                            'NO_ASSIGNED_SUPERVISOR'
                        );
                    }
                }

                $initialStatus = $requiresApproval
                    ? BookingStatus::PENDING
                    : BookingStatus::CONFIRMED;

                $booking = new Booking(
                    id: null,
                    userId: $userId,
                    resourceId: $resourceId,
                    timeSlotId: $timeSlotId,
                    purpose: $purpose,
                    status: $initialStatus
                );

                $created = $this->bookingRepository->create($booking);
                $createdId = $created->getId();

                if ($createdId === null || $createdId <= 0) {
                    throw new RuntimeException(
                        'Created booking has no valid ID.'
                    );
                }

                if ($requiresApproval) {
                    $this->approvalRepository->create(
                        new BookingApproval(
                            id: null,
                            bookingId: $createdId,
                            supervisorId: $supervisorId,
                            status: BookingApproval::PENDING
                        )
                    );
                }

                $this->dispatchWithinTransaction(
                    new BookingCreated($created, $userId)
                );

                return Result::success(
                    $this->serializeBooking($created),
                    $requiresApproval
                        ? 'Booking created and submitted for approval.'
                        : 'Booking created and approved successfully.'
                );
            }
        );
    }

    /**
     * Update an existing booking inside one transaction.
     *
     * Lock order: booking, then target resource and time slot.
     *
     * @param array<string, mixed> $input Booking update input.
     * @return Result Updated booking result.
     */
    public function updateBooking(array $input): Result
    {
        $data = [
            'booking_id' => $input['booking_id'] ?? null,
            'resource_id' => $input['resource_id'] ?? null,
            'time_slot_id' => $input['time_slot_id'] ?? null,
            'booking_date' => $input['booking_date'] ?? null,
            'purpose' => $input['purpose'] ?? null,
        ];

        $this->validator->validateUpdate($data);

        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $bookingId = (int) $data['booking_id'];
        $resourceId = (int) $data['resource_id'];
        $timeSlotId = (int) $data['time_slot_id'];
        $bookingDate = trim((string) $data['booking_date']);
        $purpose = trim((string) $data['purpose']);

        return $this->transaction->run(
            function () use (
                $userId,
                $bookingId,
                $resourceId,
                $timeSlotId,
                $bookingDate,
                $purpose
            ): Result {
                $initial = $this->bookingRepository->findById(
                    $bookingId
                );

                if ($initial === null) {
                    return Result::failure(
                        'Booking not found.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                $this->bookingRepository->lockUserForBooking(
                    $initial->getUserId()
                );

                $existing = $this->bookingRepository->findByIdForUpdate(
                    $bookingId
                );

                if ($existing === null) {
                    return Result::failure(
                        'Booking not found.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                if ($existing->getUserId() !== $initial->getUserId()) {
                    throw new RuntimeException(
                        'Booking owner changed during update.'
                    );
                }

                if (
                    !in_array(
                        $existing->getStatus(),
                        [
                            BookingStatus::PENDING,
                            BookingStatus::CONFIRMED,
                        ],
                        true
                    )
                ) {
                    return Result::failure(
                        'This booking cannot be updated in its current status.',
                        'BOOKING_UPDATE_NOT_ALLOWED'
                    );
                }

                $this->bookingRepository->lockResourceAndTimeSlot(
                    $resourceId,
                    $timeSlotId
                );

                $resource = $this->resourceRepository->findById(
                    $resourceId
                );

                if ($resource === null) {
                    return Result::failure(
                        'Resource not found.',
                        'INVALID_RESOURCE'
                    );
                }

                $resourceType = $this->resourceTypeRepository->findById(
                    $resource->getResourceTypeId()
                );

                if ($resourceType === null) {
                    return Result::failure(
                        'Resource type not found.',
                        'INVALID_RESOURCE_TYPE'
                    );
                }

                $timeSlot = $this->timeSlotRepository->findById(
                    $timeSlotId
                );

                if ($timeSlot === null) {
                    return Result::failure(
                        'Time slot not found.',
                        'INVALID_TIME_SLOT'
                    );
                }

                if ($timeSlot->getSlotDate() !== $bookingDate) {
                    return Result::failure(
                        'Time slot does not belong to the booking date.',
                        'INVALID_TIME_SLOT'
                    );
                }

                if (!$timeSlot->isActive()) {
                    return Result::failure(
                        'Time slot is not available.',
                        'TIME_SLOT_INACTIVE'
                    );
                }

                if (
                    !$resource->isActive()
                    || $resource->getStatus() !== 'available'
                ) {
                    return Result::failure(
                        'Resource is not available.',
                        'RESOURCE_INACTIVE'
                    );
                }

                $this->policyEngine->enforce(
                    $this->bookingPolicy,
                    [
                        'user_id' => $userId,
                        'action' => 'update',
                        'resource_type' => 'booking',
                        'resource_id' => $bookingId,
                        'resource' => $existing,
                        'attributes' => [
                            'owner_id' => $existing->getUserId(),
                            'booking_id' => $bookingId,
                            'booking' => $existing,
                            'resource' => $resource,
                            'resource_type' => $resourceType,
                            'time_slot' => $timeSlot,
                            'resource_id' => $resourceId,
                            'time_slot_id' => $timeSlotId,
                            'booking_date' => $bookingDate,
                        ],
                    ]
                );

                if (
                    $this->bookingRepository->hasActiveConflict(
                        $resourceId,
                        $timeSlotId,
                        $bookingId
                    )
                ) {
                    return Result::failure(
                        'Resource is already booked for this time slot.',
                        'BOOKING_CONFLICT'
                    );
                }

                $before = clone $existing;

                $existing->setResourceId($resourceId);
                $existing->setTimeSlotId($timeSlotId);
                $existing->setPurpose($purpose);

                if (!$this->bookingRepository->update($existing)) {
                    return Result::failure(
                        'Booking could not be updated.',
                        'BOOKING_UPDATE_FAILED'
                    );
                }

                $updated = $this->bookingRepository->findByIdForUpdate(
                    $bookingId
                );

                if ($updated === null) {
                    return Result::failure(
                        'Updated booking could not be retrieved.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                $this->dispatchWithinTransaction(
                    new BookingUpdated($before, $updated, $userId)
                );

                return Result::success(
                    $this->serializeBooking($updated),
                    'Booking updated successfully.'
                );
            }
        );
    }

    /**
     * Cancel an existing booking inside one transaction.
     *
     * @param array<string, mixed> $input Booking cancellation input.
     * @return Result Cancellation result.
     */
    public function cancelBooking(array $input): Result
    {
        $data = [
            'booking_id' => $input['booking_id'] ?? null,
        ];

        $this->validator->validateCancel($data);

        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $bookingId = (int) $data['booking_id'];

        return $this->transaction->run(
            function () use ($userId, $bookingId): Result {
                $booking = $this->bookingRepository->findByIdForUpdate(
                    $bookingId
                );

                if ($booking === null) {
                    return Result::failure(
                        'Booking not found.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                $this->policyEngine->enforce(
                    $this->bookingPolicy,
                    [
                        'user_id' => $userId,
                        'action' => 'cancel',
                        'resource_type' => 'booking',
                        'resource_id' => $bookingId,
                        'resource' => $booking,
                        'attributes' => [
                            'owner_id' => $booking->getUserId(),
                            'booking' => $booking,
                        ],
                    ]
                );

                $status = $booking->getStatus();

                if ($status === BookingStatus::CANCELLED) {
                    return Result::failure(
                        'Booking is already cancelled.',
                        'BOOKING_ALREADY_CANCELLED'
                    );
                }

                if (
                    !BookingStatus::canTransition(
                        $status,
                        BookingStatus::CANCELLED
                    )
                ) {
                    return Result::failure(
                        'This booking cannot be cancelled in its current status.',
                        'BOOKING_CANCELLATION_NOT_ALLOWED'
                    );
                }

                $cancelledAt = (new DateTimeImmutable())
                    ->format('Y-m-d H:i:s');

                if (
                    !$this->bookingRepository->cancel(
                        $bookingId,
                        $cancelledAt
                    )
                ) {
                    return Result::failure(
                        'Booking could not be cancelled.',
                        'BOOKING_CANCELLATION_FAILED'
                    );
                }

                $cancelled = $this->bookingRepository->findByIdForUpdate(
                    $bookingId
                );

                if ($cancelled === null) {
                    return Result::failure(
                        'Cancelled booking could not be retrieved.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                $this->dispatchWithinTransaction(
                    new BookingCancelled($cancelled, $userId)
                );

                return Result::success(
                    $this->serializeBooking($cancelled),
                    'Booking cancelled successfully.'
                );
            }
        );
    }

    /**
     * Get one booking visible to the requesting user.
     *
     * @param array<string, mixed> $input Booking lookup input.
     * @return Result Booking result.
     */
    public function getBooking(array $input): Result
    {
        $bookingId = $this->requirePositiveId(
            $input['booking_id'] ?? null,
            'Booking ID'
        );

        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $booking = $this->bookingRepository->findById($bookingId);

        if ($booking === null) {
            return Result::failure(
                'Booking not found.',
                'BOOKING_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->bookingPolicy,
            [
                'user_id' => $userId,
                'action' => 'view',
                'resource_type' => 'booking',
                'resource_id' => $bookingId,
                'resource' => $booking,
                'attributes' => [
                    'owner_id' => $booking->getUserId(),
                    'booking' => $booking,
                ],
            ]
        );

        return Result::success(
            $this->serializeBooking($booking),
            'Booking retrieved successfully.'
        );
    }

    /**
     * Get all bookings belonging to a user.
     *
     * @param array<string, mixed> $input User lookup input.
     * @return Result User booking list result.
     */
    public function getUserBookings(array $input): Result
    {
        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $bookings = $this->bookingRepository->findByUserId($userId);

        return Result::success(
            array_map(
                fn (Booking $booking): array =>
                    $this->serializeBooking($booking),
                $bookings
            ),
            'User bookings retrieved successfully.'
        );
    }

    /**
     * Search bookings using filters, free-text search, sorting and pagination.
     *
     * @param array<string, mixed> $input Search input.
     * @return Result Booking search result.
     */
    public function searchBookings(array $input): Result
    {
        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

        $filters = $input['filters'] ?? [];

        if (!is_array($filters)) {
            throw new InvalidArgumentException(
                'Booking search filters must be an array.'
            );
        }

        $sort = $input['sort'] ?? [];

        if (!is_array($sort)) {
            throw new InvalidArgumentException(
                'Booking search sort must be an array.'
            );
        }

        $limit = $input['limit'] ?? null;
        $offset = $input['offset'] ?? null;
        $search = $input['search'] ?? null;

        if ($limit !== null) {
            $limit = $this->requireNonNegativeInteger(
                $limit,
                'Search limit',
                true
            );
        }

        if ($offset !== null) {
            $offset = $this->requireNonNegativeInteger(
                $offset,
                'Search offset',
                false
            );
        }

        if ($search !== null && !is_string($search)) {
            throw new InvalidArgumentException(
                'Booking search term must be a string or null.'
            );
        }

        $canViewAll = $this->bookingPolicy->canViewAll($userId);

        if (!$canViewAll) {
            if (
                array_key_exists('user_id', $filters)
                && (int) $filters['user_id'] !== $userId
            ) {
                return Result::failure(
                    'You may only search your own bookings.',
                    'BOOKING_SCOPE_FORBIDDEN'
                );
            }

            $filters['user_id'] = $userId;
        }

        if (!$canViewAll) {
            if (
                array_key_exists('user_id', $filters)
                && (int) $filters['user_id'] !== $userId
            ) {
                return Result::failure(
                    'You may only search your own bookings.',
                    'BOOKING_SCOPE_FORBIDDEN'
                );
            }

            $filters['user_id'] = $userId;
        }

        $criteria = new SearchCriteria(
            filters: $filters,
            sort: $sort,
            limit: $limit,
            offset: $offset,
            search: $search
        );

        $bookings = $this->bookingRepository->search($criteria);
        $total = $this->bookingRepository->count($criteria);

        return Result::success(
            [
                'items' => array_map(
                    fn (Booking $booking): array =>
                        $this->serializeBooking($booking),
                    $bookings
                ),
                'total' => $total,
                'limit' => $criteria->limit(),
                'offset' => $criteria->offset(),
            ],
            'Bookings retrieved successfully.'
        );
    }

    /**
     * Add resource and time-slot information to a booking API response.
     *
     * @param Booking $booking Booking to serialize.
     * @return array<string, mixed> Enriched booking data.
     */
    private function serializeBooking(Booking $booking): array
    {
        $data = $booking->toArray();

        $resource = $this->resourceRepository->findById(
            $booking->getResourceId()
        );

        if ($resource !== null) {
            $resourceData = $resource->toArray();

            $data['resource'] = $resourceData;
            $data['resource_details'] = $resourceData;
            $data['resource_name'] = $resource->getName();
        } else {
            $data['resource'] = null;
            $data['resource_details'] = null;
            $data['resource_name'] = null;
        }

        $timeSlot = $this->timeSlotRepository->findById(
            $booking->getTimeSlotId()
        );

        if ($timeSlot !== null) {
            $slotDate = $timeSlot->getSlotDate();
            $startTime = $timeSlot->getStartTime();
            $endTime = $timeSlot->getEndTime();

            $data['time_slot'] = [
                'id' => $booking->getTimeSlotId(),
                'slot_date' => $slotDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];

            $data['slot_date'] = $slotDate;
            $data['booking_date'] = $slotDate;
            $data['start_time'] = $startTime;
            $data['end_time'] = $endTime;
        } else {
            $data['time_slot'] = null;
            $data['slot_date'] = null;
            $data['booking_date'] = null;
            $data['start_time'] = null;
            $data['end_time'] = null;
        }

        return $data;
    }

    /**
     * Require a valid positive user ID.
     *
     * @param mixed $value User ID input.
     * @return int Valid user ID.
     */
    private function requireUserId(mixed $value): int
    {
        return $this->requirePositiveId($value, 'User ID');
    }

    /**
     * Require a valid positive integer identifier.
     *
     * @param mixed $value Identifier input.
     * @param string $label Identifier label.
     * @return int Valid identifier.
     */
    private function requirePositiveId(
        mixed $value,
        string $label
    ): int {
        if (
            !is_int($value)
            && !(is_string($value) && ctype_digit($value))
        ) {
            throw new InvalidArgumentException(
                "{$label} must be a positive integer."
            );
        }

        $id = (int) $value;

        if ($id <= 0) {
            throw new InvalidArgumentException(
                "{$label} must be a positive integer."
            );
        }

        return $id;
    }

    /**
     * Validate a search pagination integer.
     *
     * @param mixed $value Pagination input.
     * @param string $label Pagination field label.
     * @param bool $allowZero Whether zero is allowed.
     * @return int Valid pagination value.
     */
    private function requireNonNegativeInteger(
        mixed $value,
        string $label,
        bool $allowZero
    ): int {
        if (
            !is_int($value)
            && !(is_string($value) && ctype_digit($value))
        ) {
            throw new InvalidArgumentException(
                "{$label} must be an integer."
            );
        }

        $number = (int) $value;

        if ($allowZero ? $number < 1 : $number < 0) {
            throw new InvalidArgumentException(
                $allowZero
                    ? "{$label} must be greater than zero."
                    : "{$label} cannot be negative."
            );
        }

        return $number;
    }

    /**
     * Audit mutations before commit and dispatch non-critical observers after commit.
     *
     * @param Event $event Event describing the completed mutation.
     */
    private function dispatchWithinTransaction(Event $event): void
    {
        if ($this->eventDispatcher === null) {
            return;
        }

        $this->eventDispatcher->dispatchCritical($event);

        $dispatcher = $this->eventDispatcher;

        $this->transaction->afterCommit(
            static function () use ($dispatcher, $event): void {
                $dispatcher->dispatchNonCritical($event);
            }
        );
    }
}