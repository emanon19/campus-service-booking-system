<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\ExceptionHandler;
use App\Core\Request;
use App\Exceptions\AuthorizationException;

function assertAuthorizationResponseSame(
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

$_SERVER['HTTP_ACCEPT'] = 'application/json';

$handler = new ExceptionHandler();

$exception = new AuthorizationException(
    'You cannot access this resource.',
    AuthorizationException::ERROR_RESOURCE_ACCESS_DENIED,
    [
        'resource_id' => 10,
    ]
);

$request = new Request();

$response = $handler->handle(
    $exception,
    $request
);

assertAuthorizationResponseSame(
    403,
    $response->statusCode(),
    'AuthorizationException resolves to HTTP 403'
);

assertAuthorizationResponseSame(
    'application/json; charset=UTF-8',
    $response->headers()['Content-Type'] ?? null,
    'AuthorizationException returns JSON content type'
);

$payload = json_decode(
    $response->content(),
    true,
    512,
    JSON_THROW_ON_ERROR
);

assertAuthorizationResponseSame(
    false,
    $payload['success'],
    'Authorization error response is unsuccessful'
);

assertAuthorizationResponseSame(
    AuthorizationException::ERROR_RESOURCE_ACCESS_DENIED,
    $payload['error']['code'],
    'Authorization error response contains correct error code'
);

assertAuthorizationResponseSame(
    'You cannot access this resource.',
    $payload['error']['message'],
    'Authorization error response contains correct message'
);

assertAuthorizationResponseSame(
    ['resource_id' => 10],
    $payload['error']['details'],
    'Authorization error response contains error details'
);

echo "ExceptionHandler authorization tests completed.\n";