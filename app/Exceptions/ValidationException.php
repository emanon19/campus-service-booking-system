<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class ValidationException extends AppException
{
    public function __construct(
        string $message = 'Validation failed.',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            422,
            $errors,
            $data,
            $previous
        );
    }
}