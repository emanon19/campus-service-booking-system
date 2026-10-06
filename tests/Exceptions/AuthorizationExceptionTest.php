<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Exceptions\AuthorizationException;
use InvalidArgumentException;

function assertSameValue(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    assert(
        $expected === $actual,
        $message . ' — expected: '
        . var_export($expected, true)
        . ', actual: '
        . var_export($actual, true)
    );

    echo "PASS: {$message}\n";
}

function assertThrows(
    string $exceptionClass,
    callable $callback,
    string $message
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        assertSameValue(
            $exceptionClass,
            $exception::class,
            $message
        );

        return;
    }

    assert(
        false,
        $message . ' — expected exception was not thrown.'
    );
}

$exception = new AuthorizationException();

assertSameValue(
    403,
    $exception->statusCode(),
    'AuthorizationException returns HTTP 403'
);

assertSameValue(
    'FORBIDDEN',
    $exception->errorCode(),
    'AuthorizationException returns FORBIDDEN error code'
);

assertSameValue(
    'You are not authorized to perform this action.',
    $exception->getMessage(),
    'AuthorizationException returns default message'
);

assertSameValue(
    [],
    $exception->errors(),
    'AuthorizationException returns empty errors'
);

assertSameValue(
    null,
    $exception->data(),
    'AuthorizationException returns null data'
);

$exception = new AuthorizationException(
    'Insufficient role.',
    AuthorizationException::ERROR_INSUFFICIENT_ROLE,
    ['required_role' => 'admin'],
    ['user_id' => 4]
);

assertSameValue(
    403,
    $exception->statusCode(),
    'AuthorizationException keeps HTTP 403 for custom authorization error'
);

assertSameValue(
    AuthorizationException::ERROR_INSUFFICIENT_ROLE,
    $exception->errorCode(),
    'AuthorizationException accepts INSUFFICIENT_ROLE'
);

assertSameValue(
    'Insufficient role.',
    $exception->getMessage(),
    'AuthorizationException accepts custom message'
);

assertSameValue(
    ['required_role' => 'admin'],
    $exception->errors(),
    'AuthorizationException preserves error details'
);

assertSameValue(
    ['user_id' => 4],
    $exception->data(),
    'AuthorizationException preserves response data'
);

assertThrows(
    InvalidArgumentException::class,
    static function (): void {
        new AuthorizationException(
            'Invalid authorization.',
            'INVALID_AUTHORIZATION_CODE'
        );
    },
    'AuthorizationException rejects invalid error code'
);

$previous = new RuntimeException('Original failure.');

$exception = new AuthorizationException(
    'Authorization failed.',
    AuthorizationException::ERROR_RESOURCE_ACCESS_DENIED,
    [],
    null,
    $previous
);

assertSameValue(
    $previous,
    $exception->getPrevious(),
    'AuthorizationException preserves previous exception'
);

assertSameValue(
    AuthorizationException::ERROR_RESOURCE_ACCESS_DENIED,
    $exception->errorCode(),
    'AuthorizationException accepts RESOURCE_ACCESS_DENIED'
);

echo "AuthorizationException tests completed.\n";