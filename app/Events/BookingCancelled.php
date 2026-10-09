<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Booking;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class BookingCancelled implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    /**
     * @param Booking $booking Booking snapshot after cancellation.
     * @param DateTimeInterface|null $occurredAt Event occurrence time.
     */
    public function __construct(
        Booking $booking,
        ?DateTimeInterface $occurredAt = null
    ) {
        $bookingId = $booking->getId();

        if ($bookingId === null || $bookingId <= 0) {
            throw new InvalidArgumentException(
                'A persisted booking is required for this event.'
            );
        }

        if ($booking->getStatus() !== 'cancelled') {
            throw new InvalidArgumentException(
                'The booking must be cancelled before emitting this event.'
            );
        }

        $this->eventPayload = [
            'booking_id' => $bookingId,
            'booking' => $booking->toArray(),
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