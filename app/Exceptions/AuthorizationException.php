<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class AuthorizationException extends AppException
{
    public const ERROR_FORBIDDEN = 'FORBIDDEN';

    public const ERROR_INSUFFICIENT_ROLE = 'INSUFFICIENT_ROLE';

    public const ERROR_RESOURCE_ACCESS_DENIED = 'RESOURCE_ACCESS_DENIED';

    public const ERROR_APPROVAL_NOT_AUTHORIZED = 'APPROVAL_NOT_AUTHORIZED';

    public const ERROR_SELF_APPROVAL_FORBIDDEN = 'SELF_APPROVAL_FORBIDDEN';

    public function __construct(
        string $message = 'You are not authorized to perform this action.',
        string $errorCode = self::ERROR_FORBIDDEN,
        array $errors = [],
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        if (!in_array(
            $errorCode,
            [
                self::ERROR_FORBIDDEN,
                self::ERROR_INSUFFICIENT_ROLE,
                self::ERROR_RESOURCE_ACCESS_DENIED,
                self::ERROR_APPROVAL_NOT_AUTHORIZED,
                self::ERROR_SELF_APPROVAL_FORBIDDEN,
            ],
            true
        )) {
            throw new \InvalidArgumentException(
                'Invalid authorization error code.'
            );
        }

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