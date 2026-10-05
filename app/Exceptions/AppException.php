<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

class AppException extends Exception
{
    protected int $statusCode;

    protected string $errorCode;

    protected array $errors;

    protected mixed $data;

    public function __construct(
        string $message = 'Application error.',
        string $errorCode = 'APPLICATION_ERROR',
        int $statusCode = 500,
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            0,
            $previous
        );

        if ($statusCode < 400 || $statusCode > 599) {
            throw new \InvalidArgumentException(
                'Application exception status code must be between 400 and 599.'
            );
        }

        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->errors = $errors;
        $this->data = $data;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function data(): mixed
    {
        return $this->data;
    }
}