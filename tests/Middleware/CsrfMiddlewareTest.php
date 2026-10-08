<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;

require_once __DIR__ . '/../bootstrap.php';

function assertMiddlewareTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertMiddlewareFalse(
    bool $condition,
    string $message
): void {
    if ($condition) {
        throw new RuntimeException($message);
    }
}

Session::start();

Session::forget('_csrf_token');

$middleware = new CsrfMiddleware();

$nextCalled = false;

$next = static function (Request $request) use (&$nextCalled): string {
    $nextCalled = true;

    return 'next';
};

$getRequest = new Request(
    [],
    [],
    [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => '/api/resource-types',
    ],
    []
);

$result = $middleware->handle(
    $getRequest,
    $next
);

assertMiddlewareTrue(
    $nextCalled,
    'Safe GET request should reach the next handler.'
);

assertMiddlewareTrue(
    $result === 'next',
    'Safe GET request should return the next handler result.'
);

$nextCalled = false;

$csrfToken = Csrf::token();

$postRequest = new Request(
    [],
    [],
    [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/resource-types',
        'HTTP_X_CSRF_TOKEN' => $csrfToken,
    ],
    []
);

$result = $middleware->handle(
    $postRequest,
    $next
);

assertMiddlewareTrue(
    $nextCalled,
    'Valid CSRF token should allow the request to reach the next handler.'
);

assertMiddlewareTrue(
    $result === 'next',
    'Valid CSRF token should return the next handler result.'
);

$nextCalled = false;

$invalidPostRequest = new Request(
    [],
    [],
    [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/resource-types',
        'HTTP_X_CSRF_TOKEN' => 'invalid-token',
    ],
    []
);

$result = $middleware->handle(
    $invalidPostRequest,
    $next
);

assertMiddlewareFalse(
    $nextCalled,
    'Invalid CSRF token must not reach the next handler.'
);

assertMiddlewareTrue(
    $result instanceof Response,
    'Invalid CSRF token should return a Response.'
);

$nextCalled = false;

$missingTokenRequest = new Request(
    [],
    [],
    [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/resource-types',
    ],
    []
);

$result = $middleware->handle(
    $missingTokenRequest,
    $next
);

assertMiddlewareFalse(
    $nextCalled,
    'Missing CSRF token must not reach the next handler.'
);

assertMiddlewareTrue(
    $result instanceof Response,
    'Missing CSRF token should return a Response.'
);

echo "PASS: CSRF middleware safe-method, valid-token, invalid-token, and missing-token handling.\n";