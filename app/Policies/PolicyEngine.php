<?php

declare(strict_types=1);

namespace App\Policies;

use App\Exceptions\BusinessRuleException;

final class PolicyEngine
{
    /**
     * Evaluate a policy and return a normalized decision.
     *
     * @param array<string, mixed> $context
     */
    public function evaluate(
        Policy $policy,
        array $context
    ): PolicyDecision {
        $allowed = $policy->check($context);

        if ($allowed) {
            return PolicyDecision::allow();
        }

        return PolicyDecision::deny();
    }

    /**
     * Check whether a policy allows an operation.
     *
     * @param array<string, mixed> $context
     */
    public function check(
        Policy $policy,
        array $context
    ): bool {
        return $this->evaluate(
            $policy,
            $context
        )->allowed();
    }

    /**
     * Require a policy to allow an operation.
     *
     * @param array<string, mixed> $context
     */
    public function enforce(
        Policy $policy,
        array $context
    ): void {
        $decision = $this->evaluate(
            $policy,
            $context
        );

        if ($decision->denied()) {
            throw new BusinessRuleException(
                $decision->message(),
                $decision->code()
            );
        }
    }
}