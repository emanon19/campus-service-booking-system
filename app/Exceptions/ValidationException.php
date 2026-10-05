<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class ValidationException extends AppException
{
    public function __construct(
        string $message = 'Validation failed.',
        string $errorCode = 'VALIDATION_ERROR',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            422,
            $errors,
            $data,
            $previous
        );
    }
}