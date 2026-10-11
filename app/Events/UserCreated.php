<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class UserCreated implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    /**
     * @param array<string, mixed> $user Public user data; never include a password hash.
     */
    public function __construct(
        array $user,
        int $actorId,
        ?DateTimeInterface $occurredAt = null
    ) {
        $userId = $user['id'] ?? null;

        if (!is_numeric($userId) || (int) $userId <= 0 || $actorId <= 0) {
            throw new InvalidArgumentException('A persisted user and valid actor ID are required.');
        }

        unset($user['password'], $user['password_hash']);

        $this->eventPayload = [
            'user_id' => (int) $userId,
            'actor_id' => $actorId,
            'after' => $user,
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