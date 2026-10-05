<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class BusinessRuleException extends AppException
{
    public function __construct(
        string $message = 'The requested operation violates an application rule.',
        string $errorCode = 'POLICY_VIOLATION',
        int $statusCode = 409,
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            $message,
            $errorCode,
            $statusCode,
            $errors,
            $data,
            $previous
        );
    }
}