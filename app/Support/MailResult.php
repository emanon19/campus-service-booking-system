<?php

declare(strict_types=1);

namespace App\Support;

final readonly class MailResult
{
    private function __construct(
        public bool $successful,
        public ?string $messageId,
        public ?string $errorCode,
        public ?string $errorMessage,
        public bool $retryable,
    ) {
    }

    /**
     * Create a successful delivery result.
     */
    public static function success(?string $messageId = null): self
    {
        return new self(
            successful: true,
            messageId: $messageId,
            errorCode: null,
            errorMessage: null,
            retryable: false,
        );
    }

    /**
     * Create a failed delivery result.
     *
     * Error messages must not contain SMTP credentials or other secrets.
     */
    public static function failure(
        string $errorCode,
        string $errorMessage,
        bool $retryable = false,
    ): self {
        return new self(
            successful: false,
            messageId: null,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            retryable: $retryable,
        );
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }
}