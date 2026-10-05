<?php

declare(strict_types=1);

namespace App\Policies;

interface Policy
{
    /**
     * Evaluate a business rule.
     *
     * @param array<string, mixed> $context
     */
    public function check(array $context): bool;
}