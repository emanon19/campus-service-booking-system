<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Middleware\RoleMiddleware;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use InvalidArgumentException;

function assertRoleMiddlewareSame(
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

function assertRoleMiddlewareThrows(
    string $exceptionClass,
    callable $callback,
    string $message
): Throwable {
    try {
        $callback();
    } catch (Throwable $exception) {
        assertRoleMiddlewareSame(
            $exceptionClass,
            $exception::class,
            $message
        );

        return $exception;
    }

    assert(
        false,
        $message . ' — expected exception was not thrown.'
    );

    throw new RuntimeException(
        'Expected exception was not thrown.'
    );
}

$authorizationService = new AuthorizationService(
    new RoleRepository(),
    new PermissionRepository()
);

$request = new Request(
    server: [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => '/admin',
        'SCRIPT_NAME' => '/index.php',
    ]
);

$adminMiddleware = new RoleMiddleware(
    $authorizationService,
    ['admin']
);

$supervisorMiddleware = new RoleMiddleware(
    $authorizationService,
    ['supervisor']
);

$managementMiddleware = new RoleMiddleware(
    $authorizationService,
    ['supervisor', 'admin']
);

Session::destroy();

assertRoleMiddlewareThrows(
    AuthenticationException::class,
    static function () use (
        $adminMiddleware,
        $request
    ): void {
        $adminMiddleware->handle(
            $request,
            static function (Request $request): string {
                return 'allowed';
            }
        );
    },
    'Unauthenticated request is rejected'
);

Session::put(
    'auth.user_id',
    4
);

$nextCalled = false;

$exception = assertRoleMiddlewareThrows(
    AuthorizationException::class,
    static function () use (
        $adminMiddleware,
        $request,
        &$nextCalled
    ): void {
        $adminMiddleware->handle(
            $request,
            static function (Request $request) use (
                &$nextCalled
            ): string {
                $nextCalled = true;

                return 'allowed';
            }
        );
    },
    'User without required role is rejected'
);

assertRoleMiddlewareSame(
    AuthorizationException::ERROR_INSUFFICIENT_ROLE,
    $exception->errorCode(),
    'Missing role returns INSUFFICIENT_ROLE'
);

assertRoleMiddlewareSame(
    403,
    $exception->statusCode(),
    'Missing role returns HTTP 403'
);

assertRoleMiddlewareSame(
    false,
    $nextCalled,
    'Next handler is not called when role is missing'
);

Session::put(
    'auth.user_id',
    2
);

$nextCalled = false;

$result = $supervisorMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'supervisor-allowed';
    }
);

assertRoleMiddlewareSame(
    true,
    $nextCalled,
    'Supervisor with required role reaches next handler'
);

assertRoleMiddlewareSame(
    'supervisor-allowed',
    $result,
    'Supervisor middleware returns next handler result'
);

Session::put(
    'auth.user_id',
    1
);

$nextCalled = false;

$result = $adminMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'admin-allowed';
    }
);

assertRoleMiddlewareSame(
    true,
    $nextCalled,
    'Admin with required role reaches next handler'
);

assertRoleMiddlewareSame(
    'admin-allowed',
    $result,
    'Admin middleware returns next handler result'
);

$nextCalled = false;

$result = $managementMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'management-allowed';
    }
);

assertRoleMiddlewareSame(
    true,
    $nextCalled,
    'Admin satisfies one of multiple required roles'
);

assertRoleMiddlewareSame(
    'management-allowed',
    $result,
    'Multiple-role middleware returns next handler result'
);

Session::put(
    'auth.user_id',
    999999
);

assertRoleMiddlewareThrows(
    AuthorizationException::class,
    static function () use (
        $supervisorMiddleware,
        $request
    ): void {
        $supervisorMiddleware->handle(
            $request,
            static function (Request $request): string {
                return 'allowed';
            }
        );
    },
    'Authenticated nonexistent user is rejected by role authorization'
);

Session::destroy();

assertRoleMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new RoleMiddleware(
            $authorizationService,
            []
        );
    },
    'Role middleware rejects an empty role list'
);

assertRoleMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new RoleMiddleware(
            $authorizationService,
            ['admin', '']
        );
    },
    'Role middleware rejects an empty role name'
);

assertRoleMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new RoleMiddleware(
            $authorizationService,
            ['admin', 123]
        );
    },
    'Role middleware rejects non-string role names'
);

echo "RoleMiddleware tests completed.\n";