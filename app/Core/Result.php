<?php

declare(strict_types=1);

namespace App\Core;

final class Result
{
    private function __construct(
        private readonly bool $success,
        private readonly mixed $data,
        private readonly string $message,
        private readonly array $errors,
        private readonly array $meta,
        private readonly ?string $errorCode
    ) {
    }

    public static function success(
        mixed $data = null,
        string $message = 'Operation completed successfully.',
        array $meta = []
    ): self {
        return new self(
            true,
            $data,
            $message,
            [],
            $meta,
            null
        );
    }

    public static function failure(
        string $message,
        string $errorCode,
        array $errors = [],
        mixed $data = null,
        array $meta = []
    ): self {
        return new self(
            false,
            $data,
            $message,
            $errors,
            $meta,
            $errorCode
        );
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public function data(): mixed
    {
        return $this->data;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function meta(): array
    {
        return $this->meta;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }
}