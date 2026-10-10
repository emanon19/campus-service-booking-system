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
     * @param int $actorId User who updated the booking.
     * @param DateTimeInterface|null $occurredAt Event occurrence time.
     */
    public function __construct(
        Booking $before,
        Booking $after,
        int $actorId,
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
            || $actorId <= 0
        ) {
            throw new InvalidArgumentException(
                'Valid booking snapshots and actor ID are required.'
            );
        }

        $this->eventPayload = [
            'booking_id' => $afterId,
            'actor_id' => $actorId,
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