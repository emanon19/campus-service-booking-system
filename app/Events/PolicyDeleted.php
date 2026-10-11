<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Policy;

final class PolicyDeleted implements Event
{
    public function __construct(
        private readonly Policy $policy,
        private readonly int $actorId
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'policy_id' => $this->policy->getId(),
            'actor_id' => $this->actorId,
            'policy' => $this->policy->toArray(),
        ];
    }
}