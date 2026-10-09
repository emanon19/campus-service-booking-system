<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Booking;
use App\Models\BookingApproval;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class BookingRejected implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    /**
     * @param Booking $booking Persisted booking snapshot.
     * @param BookingApproval $approval Persisted approval snapshot.
     * @param int $decidedBy User who rejected the booking.
     * @param DateTimeInterface|null $occurredAt Event occurrence time.
     */
    public function __construct(
        Booking $booking,
        BookingApproval $approval,
        int $decidedBy,
        ?DateTimeInterface $occurredAt = null
    ) {
        $bookingId = $booking->getId();

        if (
            $bookingId === null
            || $bookingId <= 0
            || $approval->getBookingId() !== $bookingId
            || $approval->getStatus() !== BookingApproval::REJECTED
            || $decidedBy <= 0
        ) {
            throw new InvalidArgumentException(
                'Valid persisted booking rejection data is required.'
            );
        }

        $this->eventPayload = [
            'booking_id' => $bookingId,
            'booking' => $booking->toArray(),
            'approval' => $approval->toArray(),
            'decided_by' => $decidedBy,
            'occurred_at' => self::formatOccurrenceTime($occurredAt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->eventPayload;
    }

    private static function formatOccurrenceTime(
        ?DateTimeInterface $occurredAt
    ): string {
        return DateTimeImmutable::createFromInterface(
            $occurredAt ?? new DateTimeImmutable()
        )->format('Y-m-d\TH:i:s.uP');
    }
}