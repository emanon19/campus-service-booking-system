<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;

interface ServiceInterface
{
    /**
     * Execute the service use case.
     *
     * Concrete services may expose additional domain-specific
     * public methods, but their primary application operation
     * must return a Result.
     *
     * @param array<string, mixed> $input
     */
    public function execute(array $input = []): Result;
}