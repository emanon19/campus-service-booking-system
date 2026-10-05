<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class ConflictException extends AppException
{
    public function __construct(
        string $message = 'The request conflicts with the current state.',
        string $errorCode = 'CONFLICT',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            409,
            $errors,
            $data,
            $previous
        );
    }
}