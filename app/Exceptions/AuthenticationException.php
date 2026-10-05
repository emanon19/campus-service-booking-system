<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class AuthenticationException extends AppException
{
    public function __construct(
        string $message = 'Authentication required.',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            401,
            $errors,
            $data,
            $previous
        );
    }
}