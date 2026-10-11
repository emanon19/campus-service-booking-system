<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class UserUpdated implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    /**
     * @param array<string, mixed> $before Public user data before mutation.
     * @param array<string, mixed> $after Public user data after mutation.
     */
    public function __construct(
        array $before,
        array $after,
        int $actorId,
        ?DateTimeInterface $occurredAt = null
    ) {
        $beforeId = $before['id'] ?? null;
        $afterId = $after['id'] ?? null;

        if (
            !is_numeric($beforeId)
            || !is_numeric($afterId)
            || (int) $beforeId <= 0
            || (int) $beforeId !== (int) $afterId
            || $actorId <= 0
        ) {
            throw new InvalidArgumentException('Matching persisted user snapshots and a valid actor ID are required.');
        }

        unset($before['password'], $before['password_hash']);
        unset($after['password'], $after['password_hash']);

        $this->eventPayload = [
            'user_id' => (int) $afterId,
            'actor_id' => $actorId,
            'before' => $before,
            'after' => $after,
            'occurred_at' => DateTimeImmutable::createFromInterface(
                $occurredAt ?? new DateTimeImmutable()
            )->format('Y-m-d\TH:i:s.uP'),
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->eventPayload;
    }
}