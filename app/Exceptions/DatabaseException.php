<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class DatabaseException extends AppException
{
    public function __construct(
        string $message = 'A database error occurred.',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            500,
            $errors,
            $data,
            $previous
        );
    }
}