<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Booking;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class BookingUpdated implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    /**
     * @param Booking $before Booking snapshot before the update.
     * @param Booking $after Booking snapshot after the update.
     * @param DateTimeInterface|null $occurredAt Event occurrence time.
     */
    public function __construct(
        Booking $before,
        Booking $after,
        ?DateTimeInterface $occurredAt = null
    ) {
        $beforeId = $before->getId();
        $afterId = $after->getId();

        if (
            $beforeId === null
            || $beforeId <= 0
            || $afterId === null
            || $afterId <= 0
            || $beforeId !== $afterId
        ) {
            throw new InvalidArgumentException(
                'Booking update snapshots must have the same persisted booking ID.'
            );
        }

        $this->eventPayload = [
            'booking_id' => $afterId,
            'before' => $before->toArray(),
            'after' => $after->toArray(),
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