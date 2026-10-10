<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Resource;
use InvalidArgumentException;

final class ResourceCreated implements Event
{
    /** @var array<string, mixed> */
    private readonly array $eventPayload;

    public function __construct(Resource $resource, int $actorId)
    {
        $resourceId = $resource->getId();

        if ($resourceId === null || $resourceId < 1 || $actorId < 1) {
            throw new InvalidArgumentException(
                'Resource creation event requires valid resource and actor IDs.'
            );
        }

        $this->eventPayload = [
            'resource_id' => $resourceId,
            'actor_id' => $actorId,
            'resource' => $resource->toArray(),
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->eventPayload;
    }
}