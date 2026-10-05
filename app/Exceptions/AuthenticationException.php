<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class AuthenticationException extends AppException
{
    public function __construct(
        string $message = 'Authentication required.',
        string $errorCode = 'AUTHENTICATION_REQUIRED',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            401,
            $errors,
            $data,
            $previous
        );
    }
}