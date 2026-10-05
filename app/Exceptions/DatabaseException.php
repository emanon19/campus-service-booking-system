<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class DatabaseException extends AppException
{
    public function __construct(
        string $message = 'The operation could not be completed.',
        string $errorCode = 'DATABASE_ERROR',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            500,
            $errors,
            $data,
            $previous
        );
    }
}