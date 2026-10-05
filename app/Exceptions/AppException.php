<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

class AppException extends Exception
{
    protected int $statusCode;

    protected array $errors;

    protected mixed $data;

    public function __construct(
        string $message = 'Application error.',
        int $statusCode = 500,
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $statusCode,
            $previous
        );

        $this->statusCode = $statusCode;
        $this->errors = $errors;
        $this->data = $data;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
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