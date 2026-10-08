<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Models\TimeSlot;
use App\Policies\PolicyEngine;
use App\Policies\TimeSlotPolicy;
use App\Repositories\TimeSlotRepository;
use App\Support\SearchCriteria;
use App\Validators\TimeSlotValidator;

final class TimeSlotService implements ServiceInterface
{
    public function __construct(
        private readonly TimeSlotRepository $timeSlotRepository,
        private readonly TimeSlotValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly TimeSlotPolicy $policy
    ) {
    }

    /**
     * Execute a time slot service operation.
     *
     * @param array<string, mixed> $input Service operation input.
     * @return Result Service operation result.
     */
    public function execute(array $input = []): Result
    {
        $operation = $input['operation'] ?? null;

        if (!is_string($operation) || $operation === '') {
            throw new \InvalidArgumentException(
                'Time slot operation is required.'
            );
        }

        $userId = $input['user_id'] ?? null;

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new \InvalidArgumentException(
                'Authenticated user ID is required.'
            );
        }

        $userId = (int) $userId;

        $result = match ($operation) {
            'list' => $this->list(
                $userId,
                $input['criteria'] ?? null
            ),
            'find' => $this->find(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            'create' => $this->create(
                $userId,
                (array) ($input['data'] ?? [])
            ),
            'update' => $this->update(
                $userId,
                (int) ($input['id'] ?? 0),
                (array) ($input['data'] ?? [])
            ),
            'delete' => $this->delete(
                $userId,
                (int) ($input['id'] ?? 0),
                (bool) ($input['has_booking_reference'] ?? false),
                (bool) ($input['is_system_required'] ?? false)
            ),
            'activate' => $this->activate(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            'deactivate' => $this->deactivate(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            default => throw new \InvalidArgumentException(
                "Unsupported time slot operation: {$operation}."
            ),
        };

        return Result::success($result);
    }

    /**
     * List time slots.
     *
     * @param int $userId Authenticated user ID.
     * @param SearchCriteria|null $criteria Search criteria.
     * @return array<int, TimeSlot>
     */
    public function list(
        int $userId,
        ?SearchCriteria $criteria = null
    ): array {
        $this->authorize($userId, 'view');

        return $this->timeSlotRepository->findAll($criteria);
    }

    /**
     * Find a time slot by ID.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @return TimeSlot
     */
    public function find(
        int $userId,
        int $id
    ): TimeSlot {
        $this->authorize($userId, 'view', $id);

        return $this->findOrFail($id);
    }

    /**
     * Create a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $data Time slot input.
     * @return TimeSlot
     */
    public function create(
        int $userId,
        array $data
    ): TimeSlot {
        $this->authorize($userId, 'create');

        $this->validator->validate($data);

        return $this->timeSlotRepository->create(
            TimeSlot::fromArray($data)
        );
    }

    /**
     * Update a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @param array<string, mixed> $data Time slot input.
     * @return TimeSlot
     */
    public function update(
        int $userId,
        int $id,
        array $data
    ): TimeSlot {
        $timeSlot = $this->findOrFail($id);

        $this->authorize(
            $userId,
            'update',
            $id,
            $timeSlot
        );

        $this->validator->validate($data);

        $timeSlot->setSlotDate(
            (string) $data['slot_date']
        );

        $timeSlot->setStartTime(
            (string) $data['start_time']
        );

        $timeSlot->setEndTime(
            (string) $data['end_time']
        );

        $timeSlot->setPeak(
            (bool) $data['is_peak']
        );

        $timeSlot->setActive(
            (bool) $data['is_active']
        );

        return $this->timeSlotRepository->update($timeSlot);
    }

    /**
     * Delete a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @param bool $hasBookingReference Whether the slot is referenced by a booking.
     * @param bool $isSystemRequired Whether the slot is required by the system.
     */
    public function delete(
        int $userId,
        int $id,
        bool $hasBookingReference = false,
        bool $isSystemRequired = false
    ): void {
        $timeSlot = $this->findOrFail($id);

        $this->authorize(
            $userId,
            'delete',
            $id,
            $timeSlot,
            [
                'has_booking_reference' => $hasBookingReference,
                'is_system_required' => $isSystemRequired,
            ]
        );

        if (!$this->timeSlotRepository->delete($id)) {
            throw new ConflictException(
                'The time slot could not be deleted.',
                'TIME_SLOT_DELETE_FAILED'
            );
        }
    }

    /**
     * Activate a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @return TimeSlot
     */
    public function activate(
        int $userId,
        int $id
    ): TimeSlot {
        return $this->changeActiveStatus(
            $userId,
            $id,
            true
        );
    }

    /**
     * Deactivate a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @return TimeSlot
     */
    public function deactivate(
        int $userId,
        int $id
    ): TimeSlot {
        return $this->changeActiveStatus(
            $userId,
            $id,
            false
        );
    }

    /**
     * Find a time slot or throw when it does not exist.
     *
     * @param int $id Time slot ID.
     * @return TimeSlot
     */
    private function findOrFail(int $id): TimeSlot
    {
        if ($id <= 0) {
            throw new NotFoundException(
                'Time slot not found.',
                'TIME_SLOT_NOT_FOUND'
            );
        }

        $timeSlot = $this->timeSlotRepository->findById($id);

        if ($timeSlot === null) {
            throw new NotFoundException(
                'Time slot not found.',
                'TIME_SLOT_NOT_FOUND'
            );
        }

        return $timeSlot;
    }

    /**
     * Change the active status of a time slot.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Time slot ID.
     * @param bool $active Desired active status.
     * @return TimeSlot
     */
    private function changeActiveStatus(
        int $userId,
        int $id,
        bool $active
    ): TimeSlot {
        $timeSlot = $this->findOrFail($id);

        $this->authorize(
            $userId,
            $active ? 'activate' : 'deactivate',
            $id,
            $timeSlot
        );

        if ($timeSlot->isActive() === $active) {
            return $timeSlot;
        }

        $timeSlot->setActive($active);

        return $this->timeSlotRepository->update($timeSlot);
    }

    /**
     * Authorize a time slot operation.
     *
     * @param int $userId Authenticated user ID.
     * @param string $action Authorization action.
     * @param int|null $resourceId Time slot ID.
     * @param TimeSlot|null $timeSlot Time slot resource.
     * @param array<string, mixed> $attributes Additional policy attributes.
     */
    private function authorize(
        int $userId,
        string $action,
        ?int $resourceId = null,
        ?TimeSlot $timeSlot = null,
        array $attributes = []
    ): void {
        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => 'time_slot',
                'resource_id' => $resourceId,
                'resource' => $timeSlot,
                'attributes' => $attributes,
            ]
        );
    }
}