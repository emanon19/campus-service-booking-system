<?php

declare(strict_types=1);

namespace App\Policies;

final class PolicyEngine
{
    /**
     * @param array<string, mixed> $context
     */
    public function check(
        Policy $policy,
        array $context
    ): bool {
        return $policy->check($context);
    }

    /**
     * Require a policy to pass.
     *
     * @param array<string, mixed> $context
     */
    public function enforce(
        Policy $policy,
        array $context
    ): void {
        if (!$this->check($policy, $context)) {
            throw new \App\Exceptions\AuthorizationException(
                'This operation is not allowed by the applicable policy.',
                'POLICY_VIOLATION'
            );
        }
    }
}