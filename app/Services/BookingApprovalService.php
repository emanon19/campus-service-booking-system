<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Events\BookingApproved;
use App\Events\BookingRejected;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Policies\ApprovalPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\BookingApprovalRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingStatusHistoryRepository;
use App\Support\BookingStatus;
use App\Support\Transaction;
use App\Validators\ApprovalValidator;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

final class BookingApprovalService implements ServiceInterface
{
    public function __construct(
        private readonly BookingRepository $bookingRepository,
        private readonly BookingApprovalRepository $approvalRepository,
        private readonly BookingStatusHistoryRepository $historyRepository,
        private readonly ApprovalValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly ApprovalPolicy $approvalPolicy,
        private readonly Transaction $transaction,
        private readonly ?EventDispatcher $eventDispatcher = null
    ) {
    }

    /**
     * Execute an approval decision.
     *
     * @param array<string, mixed> $input Service input.
     * @return Result Decision result.
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || trim($action) === '') {
            throw new InvalidArgumentException(
                'Booking approval service action is required.'
            );
        }

        return match (strtolower(trim($action))) {
            'approve' => $this->decide(
                $input,
                BookingApproval::APPROVED
            ),
            'reject' => $this->decide(
                $input,
                BookingApproval::REJECTED
            ),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported booking approval service action: %s',
                    $action
                )
            ),
        };
    }

    /**
     * Approve or reject a pending booking atomically.
     *
     * @param array<string, mixed> $input Decision input.
     * @param string $decision Approval decision.
     * @return Result Decision result.
     */
    public function decide(array $input, string $decision): Result
    {
        if (!in_array(
            $decision,
            [
                BookingApproval::APPROVED,
                BookingApproval::REJECTED,
            ],
            true
        )) {
            throw new InvalidArgumentException(
                'Approval decision must be approved or rejected.'
            );
        }

        $this->validator->validateDecision([
            'booking_id' => $input['booking_id'] ?? null,
            'decision' => $decision,
            'comment' => $input['comment'] ?? null,
        ]);

        $userId = $this->requirePositiveId(
            $input['user_id'] ?? null,
            'User ID'
        );

        $bookingId = $this->requirePositiveId(
            $input['booking_id'] ?? null,
            'Booking ID'
        );

        $comment = $input['comment'] ?? null;
        $comment = is_string($comment) ? trim($comment) : null;

        if (
            $decision === BookingApproval::REJECTED
            && ($comment === null || $comment === '')
        ) {
            return Result::failure(
                'A rejection reason is required.',
                'APPROVAL_COMMENT_REQUIRED'
            );
        }

        return $this->transaction->run(
            function () use (
                $userId,
                $bookingId,
                $decision,
                $comment
            ): Result {
                $booking = $this->bookingRepository->findByIdForUpdate(
                    $bookingId
                );

                if ($booking === null) {
                    return Result::failure(
                        'Booking not found.',
                        'BOOKING_NOT_FOUND'
                    );
                }

                $approval = $this->approvalRepository
                    ->findByBookingIdForUpdate($bookingId);

                if ($approval === null) {
                    return Result::failure(
                        'Approval record not found for this booking.',
                        'APPROVAL_NOT_FOUND'
                    );
                }

                if ($approval->getStatus() !== BookingApproval::PENDING) {
                    return Result::failure(
                        'This booking approval has already been decided.',
                        'APPROVAL_ALREADY_DECIDED'
                    );
                }

                if ($booking->getStatus() !== BookingStatus::PENDING) {
                    return Result::failure(
                        'Only pending bookings can be approved or rejected.',
                        'BOOKING_APPROVAL_NOT_ALLOWED'
                    );
                }

                $this->policyEngine->enforce(
                    $this->approvalPolicy,
                    [
                        'user_id' => $userId,
                        'action' => $decision === BookingApproval::APPROVED
                            ? 'approve'
                            : 'reject',
                        'resource_type' => 'booking_approval',
                        'resource_id' => $approval->getId(),
                        'resource' => $approval,
                        'attributes' => [
                            'supervisor_id' => $approval->getSupervisorId(),
                            'booking' => $booking,
                            'approval' => $approval,
                        ],
                    ]
                );

                $newBookingStatus = $decision === BookingApproval::APPROVED
                    ? BookingStatus::CONFIRMED
                    : BookingStatus::REJECTED;

                if (!BookingStatus::canTransition(
                    $booking->getStatus(),
                    $newBookingStatus
                )) {
                    return Result::failure(
                        'The requested booking status transition is not allowed.',
                        'BOOKING_STATUS_TRANSITION_INVALID'
                    );
                }

                $decidedAt = (new DateTimeImmutable())
                    ->format('Y-m-d H:i:s');

                $oldBookingStatus = $booking->getStatus();

                $approval->setStatus($decision);
                $approval->setComment($comment);
                $approval->setDecidedAt($decidedAt);

                if (!$this->approvalRepository->updateDecision($approval)) {
                    throw new RuntimeException(
                        'Booking approval could not be updated.'
                    );
                }

                if (!$this->bookingRepository->updateStatus(
                    $bookingId,
                    $newBookingStatus
                )) {
                    throw new RuntimeException(
                        'Booking status could not be updated.'
                    );
                }

                $this->historyRepository->create(
                    bookingId: $bookingId,
                    oldStatus: $oldBookingStatus,
                    newStatus: $newBookingStatus,
                    changedBy: $userId,
                    reason: $comment
                );

                $updatedBooking = $this->bookingRepository
                    ->findByIdForUpdate($bookingId);

                $updatedApproval = $this->approvalRepository
                    ->findByBookingId($bookingId);

                if (
                    $updatedBooking === null
                    || $updatedApproval === null
                ) {
                    throw new RuntimeException(
                        'The completed approval could not be retrieved.'
                    );
                }

                if ($decision === BookingApproval::APPROVED) {
                    $this->dispatchWithinTransaction(
                        new BookingApproved(
                            $updatedBooking,
                            $updatedApproval,
                            $userId
                        )
                    );
                } else {
                    $this->dispatchWithinTransaction(
                        new BookingRejected(
                            $updatedBooking,
                            $updatedApproval,
                            $userId
                        )
                    );
                }

                return Result::success(
                    [
                        'booking' => $updatedBooking->toArray(),
                        'approval' => $updatedApproval->toArray(),
                    ],
                    $decision === BookingApproval::APPROVED
                        ? 'Booking approved successfully.'
                        : 'Booking rejected successfully.'
                );
            }
        );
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
     * Audit the decision before commit and dispatch non-critical observers after commit.
     *
     * @param Event $event Event describing the completed decision.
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

    /**
     * Retrieve pending approvals visible to the authenticated user.
     *
     * @param int $userId Authenticated user ID.
     * @param int $limit Maximum number of records.
     * @param int $offset Number of records to skip.
     * @return Result
     */
    public function pendingQueue(
        int $userId,
        int $limit = 100,
        int $offset = 0
    ): Result {
        if ($userId <= 0) {
            return Result::failure(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        $this->policyEngine->enforce(
            $this->approvalPolicy,
            [
                'user_id' => $userId,
                'action' => 'view',
                'resource_type' => 'booking_approval',
            ]
        );

        $supervisorId = $this->approvalPolicy->canViewAll($userId)
            ? null
            : $userId;

        $items = $this->approvalRepository->findPendingQueue(
            $supervisorId,
            $limit,
            $offset
        );

        return Result::success([
            'items' => $items,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'count' => count($items),
            ],
        ]);
    }
}