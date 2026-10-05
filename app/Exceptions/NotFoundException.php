<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class NotFoundException extends AppException
{
    public function __construct(
        string $message = 'The requested resource was not found.',
        string $errorCode = 'RESOURCE_NOT_FOUND',
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            404,
            $errors,
            $data,
            $previous
        );
    }
}