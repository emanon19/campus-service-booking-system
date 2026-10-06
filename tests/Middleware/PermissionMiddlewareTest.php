<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Middleware\PermissionMiddleware;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

function assertPermissionMiddlewareSame(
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

function assertPermissionMiddlewareThrows(
    string $exceptionClass,
    callable $callback,
    string $message
): Throwable {
    try {
        $callback();
    } catch (Throwable $exception) {
        assertPermissionMiddlewareSame(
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
        'REQUEST_URI' => '/resources',
        'SCRIPT_NAME' => '/index.php',
    ]
);

$viewResourceMiddleware = new PermissionMiddleware(
    $authorizationService,
    ['resources.view']
);

$adminPermissionMiddleware = new PermissionMiddleware(
    $authorizationService,
    ['system_settings.update']
);

$multiplePermissionMiddleware = new PermissionMiddleware(
    $authorizationService,
    [
        'resources.view',
        'system_settings.update',
    ]
);

Session::destroy();

assertPermissionMiddlewareThrows(
    AuthenticationException::class,
    static function () use (
        $viewResourceMiddleware,
        $request
    ): void {
        $viewResourceMiddleware->handle(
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

$exception = assertPermissionMiddlewareThrows(
    AuthorizationException::class,
    static function () use (
        $adminPermissionMiddleware,
        $request,
        &$nextCalled
    ): void {
        $adminPermissionMiddleware->handle(
            $request,
            static function (Request $request) use (
                &$nextCalled
            ): string {
                $nextCalled = true;

                return 'allowed';
            }
        );
    },
    'User without required permission is rejected'
);

assertPermissionMiddlewareSame(
    AuthorizationException::ERROR_FORBIDDEN,
    $exception->errorCode(),
    'Missing permission returns FORBIDDEN'
);

assertPermissionMiddlewareSame(
    403,
    $exception->statusCode(),
    'Missing permission returns HTTP 403'
);

assertPermissionMiddlewareSame(
    false,
    $nextCalled,
    'Next handler is not called when permission is missing'
);

Session::put(
    'auth.user_id',
    4
);

$nextCalled = false;

$result = $viewResourceMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'resource-view-allowed';
    }
);

assertPermissionMiddlewareSame(
    true,
    $nextCalled,
    'User with required permission reaches next handler'
);

assertPermissionMiddlewareSame(
    'resource-view-allowed',
    $result,
    'Permission middleware returns next handler result'
);

Session::put(
    'auth.user_id',
    1
);

$nextCalled = false;

$result = $adminPermissionMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'admin-permission-allowed';
    }
);

assertPermissionMiddlewareSame(
    true,
    $nextCalled,
    'Admin with required permission reaches next handler'
);

assertPermissionMiddlewareSame(
    'admin-permission-allowed',
    $result,
    'Admin permission middleware returns next handler result'
);

$nextCalled = false;

$result = $multiplePermissionMiddleware->handle(
    $request,
    static function (Request $request) use (
        &$nextCalled
    ): string {
        $nextCalled = true;

        return 'multiple-permission-allowed';
    }
);

assertPermissionMiddlewareSame(
    true,
    $nextCalled,
    'User with one of multiple permissions is allowed'
);

assertPermissionMiddlewareSame(
    'multiple-permission-allowed',
    $result,
    'Multiple-permission middleware returns next handler result'
);

Session::put(
    'auth.user_id',
    999999
);

assertPermissionMiddlewareThrows(
    AuthorizationException::class,
    static function () use (
        $viewResourceMiddleware,
        $request
    ): void {
        $viewResourceMiddleware->handle(
            $request,
            static function (Request $request): string {
                return 'allowed';
            }
        );
    },
    'Authenticated nonexistent user is rejected by permission authorization'
);

Session::destroy();

assertPermissionMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new PermissionMiddleware(
            $authorizationService,
            []
        );
    },
    'Permission middleware rejects an empty permission list'
);

assertPermissionMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new PermissionMiddleware(
            $authorizationService,
            [
                'resources.view',
                '',
            ]
        );
    },
    'Permission middleware rejects an empty permission name'
);

assertPermissionMiddlewareThrows(
    InvalidArgumentException::class,
    static function () use (
        $authorizationService
    ): void {
        new PermissionMiddleware(
            $authorizationService,
            [
                'resources.view',
                123,
            ]
        );
    },
    'Permission middleware rejects non-string permission names'
);

echo "PermissionMiddleware tests completed.\n";