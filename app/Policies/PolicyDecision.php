<?php

declare(strict_types=1);

namespace App\Policies;

final class PolicyDecision
{
    private function __construct(
        private readonly bool $allowed,
        private readonly string $code,
        private readonly string $message
    ) {
    }

    public static function allow(
        string $code = 'POLICY_ALLOWED',
        string $message = 'The operation is allowed.'
    ): self {
        return new self(
            true,
            $code,
            $message
        );
    }

    public static function deny(
        string $code = 'POLICY_VIOLATION',
        string $message = 'The operation is not allowed by policy.'
    ): self {
        return new self(
            false,
            $code,
            $message
        );
    }

    public function allowed(): bool
    {
        return $this->allowed;
    }

    public function denied(): bool
    {
        return !$this->allowed;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function message(): string
    {
        return $this->message;
    }
}