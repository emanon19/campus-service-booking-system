<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Policy;

final class PolicyActivated implements Event
{
    /**
     * @param Policy $before Policy before activation.
     * @param Policy $after Policy after activation.
     * @param int $actorId Authenticated actor ID.
     */
    public function __construct(
        private readonly Policy $before,
        private readonly Policy $after,
        private readonly int $actorId
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'policy_id' => $this->after->getId(),
            'actor_id' => $this->actorId,
            'before' => $this->before->toArray(),
            'after' => $this->after->toArray(),
        ];
    }
}