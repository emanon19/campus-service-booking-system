<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Middleware\AuthMiddleware;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;
use App\Core\Database;

function assertAuthMiddlewareSame(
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

function assertAuthMiddlewareThrows(
    string $exceptionClass,
    callable $callback,
    string $message
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        assertAuthMiddlewareSame(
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

$userRepository = new UserRepository();
$passwordHasher = new PasswordHasher();

$authService = new AuthService(
    $userRepository,
    $passwordHasher
);

$middleware = new AuthMiddleware(
    $authService
);

$request = new Request(
    server: [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => '/protected',
        'SCRIPT_NAME' => '/index.php',
    ]
);

Session::destroy();

$nextCalled = false;

$result = null;

assertAuthMiddlewareThrows(
    AuthenticationException::class,
    static function () use (
        $middleware,
        $request,
        &$nextCalled
    ): void {
        $middleware->handle(
            $request,
            static function (Request $request) use (
                &$nextCalled
            ): string {
                $nextCalled = true;

                return 'allowed';
            }
        );
    },
    'Unauthenticated request is rejected'
);

assertAuthMiddlewareSame(
    false,
    $nextCalled,
    'Next handler is not called for unauthenticated request'
);

Session::put(
    'auth.user_id',
    4
);

$nextCalled = false;

$result = $middleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'allowed';
    }
);

assertAuthMiddlewareSame(
    true,
    $nextCalled,
    'Authenticated active user reaches next handler'
);

assertAuthMiddlewareSame(
    'allowed',
    $result,
    'Middleware returns next handler result'
);

Session::put(
    'auth.user_id',
    999999
);

$nextCalled = false;

assertAuthMiddlewareThrows(
    AuthenticationException::class,
    static function () use (
        $middleware,
        $request
    ): void {
        $middleware->handle(
            $request,
            static function (Request $request): string {
                return 'allowed';
            }
        );
    },
    'Session containing nonexistent user is rejected'
);

assertAuthMiddlewareSame(
    false,
    Session::has('auth.user_id'),
    'Invalid authenticated session is cleared'
);

Session::put(
    'auth.user_id',
    '4'
);

$nextCalled = false;

$result = $middleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'allowed';
    }
);

assertAuthMiddlewareSame(
    true,
    $nextCalled,
    'Numeric-string authenticated user ID is accepted'
);

assertAuthMiddlewareSame(
    'allowed',
    $result,
    'Numeric-string session ID returns next handler result'
);

Session::destroy();

echo "AuthMiddleware tests completed.\n";