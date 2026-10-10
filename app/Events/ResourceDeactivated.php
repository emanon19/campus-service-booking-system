<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Resource;
use InvalidArgumentException;

final class ResourceDeactivated implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    public function __construct(
        Resource $before,
        Resource $after,
        int $actorId
    ) {
        $beforeId = $before->getId();
        $afterId = $after->getId();

        if (
            $beforeId === null
            || $beforeId < 1
            || $afterId !== $beforeId
            || $actorId < 1
        ) {
            throw new InvalidArgumentException(
                'Resource deactivation snapshots must have the same persisted ID and a valid actor ID.'
            );
        }

        $this->eventPayload = [
            'resource_id' => $afterId,
            'actor_id' => $actorId,
            'before' => $before->toArray(),
            'after' => $after->toArray(),
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->eventPayload;
    }
}