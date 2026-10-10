<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\BookingApproved;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingRejected;
use App\Events\BookingUpdated;
use App\Events\Event;
use App\Services\AuditLogService;
use InvalidArgumentException;

final class AuditLogObserver implements Observer
{
    private const BOOKING_FIELDS = [
        'id',
        'user_id',
        'resource_id',
        'time_slot_id',
        'purpose',
        'status',
        'created_at',
        'updated_at',
        'cancelled_at',
    ];

    private const APPROVAL_FIELDS = [
        'id',
        'booking_id',
        'supervisor_id',
        'status',
        'decision',
        'comment',
        'decided_at',
        'created_at',
        'updated_at',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    /**
     * Record an audit entry for a supported booking event.
     *
     * @param Event $event Dispatched application event.
     */
    public function handle(Event $event): void
    {
        $payload = $event->payload();

        match (true) {
            $event instanceof BookingCreated => $this->recordBookingCreated($payload),
            $event instanceof BookingUpdated => $this->recordBookingUpdated($payload),
            $event instanceof BookingCancelled => $this->recordBookingCancelled($payload),
            $event instanceof BookingApproved => $this->recordBookingDecision(
                $payload,
                'booking.approved'
            ),
            $event instanceof BookingRejected => $this->recordBookingDecision(
                $payload,
                'booking.rejected'
            ),
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $payload Event payload.
     */
    private function recordBookingCreated(array $payload): void
    {
        $booking = $this->requireArray($payload, 'booking');
        $bookingId = $this->requireBookingId($payload, $booking);

        $this->auditLogService->record([
            'user_id' => null,
            'action' => 'booking.created',
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'old_data' => null,
            'new_data' => [
                'booking' => $this->snapshot(
                    $booking,
                    self::BOOKING_FIELDS
                ),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $payload Event payload.
     */
    private function recordBookingUpdated(array $payload): void
    {
        $before = $this->requireArray($payload, 'before');
        $after = $this->requireArray($payload, 'after');
        $bookingId = $this->requireBookingId($payload, $after);

        $this->auditLogService->record([
            'user_id' => null,
            'action' => 'booking.updated',
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'old_data' => [
                'booking' => $this->snapshot(
                    $before,
                    self::BOOKING_FIELDS
                ),
            ],
            'new_data' => [
                'booking' => $this->snapshot(
                    $after,
                    self::BOOKING_FIELDS
                ),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $payload Event payload.
     */
    private function recordBookingCancelled(array $payload): void
    {
        $booking = $this->requireArray($payload, 'booking');
        $bookingId = $this->requireBookingId($payload, $booking);

        $this->auditLogService->record([
            'user_id' => null,
            'action' => 'booking.cancelled',
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'old_data' => null,
            'new_data' => [
                'booking' => $this->snapshot(
                    $booking,
                    self::BOOKING_FIELDS
                ),
            ],
        ]);
    }

    /**
     * Record an approval or rejection, including the persisted decision comment.
     *
     * @param array<string, mixed> $payload Event payload.
     * @param string $action Audit action name.
     */
    private function recordBookingDecision(
        array $payload,
        string $action
    ): void {
        $booking = $this->requireArray($payload, 'booking');
        $approval = $this->requireArray($payload, 'approval');
        $bookingId = $this->requireBookingId($payload, $booking);
        $decidedBy = $payload['decided_by'] ?? null;

        if (!is_int($decidedBy) || $decidedBy < 1) {
            throw new InvalidArgumentException(
                'Booking decision event requires a valid decision-maker ID.'
            );
        }

        $this->auditLogService->record([
            'user_id' => $decidedBy,
            'action' => $action,
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'old_data' => null,
            'new_data' => [
                'booking' => $this->snapshot(
                    $booking,
                    self::BOOKING_FIELDS
                ),
                'approval' => $this->snapshot(
                    $approval,
                    self::APPROVAL_FIELDS
                ),
                'decided_by' => $decidedBy,
            ],
        ]);
    }

    /**
     * Require an array field in an event payload.
     *
     * @param array<string, mixed> $payload Event payload.
     * @param string $field Payload field name.
     * @return array<string, mixed>
     */
    private function requireArray(array $payload, string $field): array
    {
        $value = $payload[$field] ?? null;

        if (!is_array($value)) {
            throw new InvalidArgumentException(
                sprintf('Booking event field "%s" must be an array.', $field)
            );
        }

        return $value;
    }

    /**
     * Resolve and validate the persisted booking ID.
     *
     * @param array<string, mixed> $payload Event payload.
     * @param array<string, mixed> $booking Booking snapshot.
     */
    private function requireBookingId(
        array $payload,
        array $booking
    ): int {
        $payloadId = $payload['booking_id'] ?? null;
        $bookingId = $booking['id'] ?? null;

        if (
            !is_int($payloadId)
            || $payloadId < 1
            || !is_int($bookingId)
            || $bookingId < 1
            || $payloadId !== $bookingId
        ) {
            throw new InvalidArgumentException(
                'Booking event requires matching valid booking IDs.'
            );
        }

        return $payloadId;
    }

    /**
     * Build a minimal snapshot from explicitly allowed fields.
     *
     * @param array<string, mixed> $data Source data.
     * @param list<string> $allowedFields Allowed snapshot fields.
     * @return array<string, mixed>
     */
    private function snapshot(array $data, array $allowedFields): array
    {
        return array_intersect_key(
            $data,
            array_flip($allowedFields)
        );
    }
}