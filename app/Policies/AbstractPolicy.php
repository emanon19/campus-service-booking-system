<?php

declare(strict_types=1);

namespace App\Policies;

abstract class AbstractPolicy implements Policy
{
    /**
     * Evaluate whether an operation is allowed.
     *
     * @param array<string, mixed> $context
     */
    final public function check(array $context): bool
    {
        return $this->can(
            AuthorizationContext::fromArray($context)
        );
    }

    /**
     * Determine whether the operation is authorized.
     */
    abstract public function can(
        AuthorizationContext $context
    ): bool;
}