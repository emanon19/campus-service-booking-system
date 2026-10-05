<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class AuthorizationException extends AppException
{
    public function __construct(
        string $message = 'You are not authorized to perform this action.',
        string $errorCode = 'FORBIDDEN',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            403,
            $errors,
            $data,
            $previous
        );
    }
}