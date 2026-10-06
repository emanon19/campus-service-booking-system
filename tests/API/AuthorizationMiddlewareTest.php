<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\ExceptionHandler;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\AuthService;
use App\Services\AuthorizationService;

function apiAuthorizationMiddlewareTestAssert(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new \RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo 'PASS: ' . $message . PHP_EOL;
}

function apiAuthorizationMiddlewareTestJsonRequest(
    string $uri
): Request {
    $server = $_SERVER;

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

    try {
        return new Request();
    } finally {
        $_SERVER = $server;
    }
}

$authorizationService = new AuthorizationService(
    new \App\Repositories\RoleRepository(),
    new \App\Repositories\PermissionRepository()
);

$authService = new AuthService(
    new \App\Repositories\UserRepository(),
    new \App\Security\PasswordHasher()
);

$authMiddleware = new AuthMiddleware(
    $authService
);

$roleMiddleware = new RoleMiddleware(
    $authorizationService,
    ['admin']
);

$permissionMiddleware = new PermissionMiddleware(
    $authorizationService,
    ['system_settings.update']
);

$router = new Router();

$router->get(
    '/api/test/auth-required',
    function (Request $request): Response {
        return Response::success([
            'authorized' => true,
        ]);
    },
    [
        $authMiddleware,
    ]
);

$router->get(
    '/api/test/admin-required',
    function (Request $request): Response {
        return Response::success([
            'authorized' => true,
        ]);
    },
    [
        $authMiddleware,
        $roleMiddleware,
    ]
);

$router->get(
    '/api/test/settings-permission-required',
    function (Request $request): Response {
        return Response::success([
            'authorized' => true,
        ]);
    },
    [
        $authMiddleware,
        $permissionMiddleware,
    ]
);

$sessionUserId = \App\Core\Session::get('auth.user_id');

try {
    \App\Core\Session::forget('auth.user_id');

    /*
     * 401 — unauthenticated API request.
     */
    try {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/auth-required'
        );

        $router->dispatch($request);

        apiAuthorizationMiddlewareTestAssert(
            false,
            'Unauthenticated API request is rejected.'
        );
    } catch (AuthenticationException $exception) {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/auth-required'
        );

        $response = (new ExceptionHandler())->handle(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->statusCode() === 401,
            'Unauthenticated API request returns HTTP 401.'
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Unauthenticated API response uses JSON content type.'
        );

        apiAuthorizationMiddlewareTestAssert(
            is_array($payload)
            && ($payload['success'] ?? null) === false,
            'Unauthenticated API response has success=false.'
        );

        apiAuthorizationMiddlewareTestAssert(
            ($payload['error']['code'] ?? null)
                === 'AUTHENTICATION_REQUIRED',
            'Unauthenticated API response uses AUTHENTICATION_REQUIRED.'
        );
    }

    /*
     * Authenticate a normal development user.
     */
    \App\Core\Session::put(
        'auth.user_id',
        4
    );

    try {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/admin-required'
        );

        $router->dispatch($request);

        apiAuthorizationMiddlewareTestAssert(
            false,
            'Unauthorized role request is rejected.'
        );
    } catch (AuthorizationException $exception) {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/admin-required'
        );

        $response = (new ExceptionHandler())->handle(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->statusCode() === 403,
            'Unauthorized role request returns HTTP 403.'
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Unauthorized role response uses JSON content type.'
        );

        apiAuthorizationMiddlewareTestAssert(
            is_array($payload)
            && ($payload['success'] ?? null) === false,
            'Unauthorized role response has success=false.'
        );

        apiAuthorizationMiddlewareTestAssert(
            ($payload['error']['code'] ?? null)
                === AuthorizationException::ERROR_INSUFFICIENT_ROLE,
            'Unauthorized role response uses INSUFFICIENT_ROLE.'
        );
    }

    try {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/settings-permission-required'
        );

        $router->dispatch($request);

        apiAuthorizationMiddlewareTestAssert(
            false,
            'Unauthorized permission request is rejected.'
        );
    } catch (AuthorizationException $exception) {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/settings-permission-required'
        );

        $response = (new ExceptionHandler())->handle(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->statusCode() === 403,
            'Unauthorized permission request returns HTTP 403.'
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Unauthorized permission response uses JSON content type.'
        );

        apiAuthorizationMiddlewareTestAssert(
            is_array($payload)
            && ($payload['success'] ?? null) === false,
            'Unauthorized permission response has success=false.'
        );

        apiAuthorizationMiddlewareTestAssert(
            ($payload['error']['code'] ?? null)
                === AuthorizationException::ERROR_FORBIDDEN,
            'Unauthorized permission response uses FORBIDDEN.'
        );
    }

    /*
     * AJAX requests must receive the same JSON authorization contract.
     */
    try {
        \App\Core\Session::forget('auth.user_id');

        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/auth-required'
        );

        $router->dispatch($request);

        apiAuthorizationMiddlewareTestAssert(
            false,
            'AJAX request without authentication is rejected.'
        );
    } catch (AuthenticationException $exception) {
        $request = apiAuthorizationMiddlewareTestJsonRequest(
            '/api/test/auth-required'
        );

        $response = (new ExceptionHandler())->handle(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        apiAuthorizationMiddlewareTestAssert(
            $response->statusCode() === 401,
            'AJAX authorization failure returns HTTP 401.'
        );

        apiAuthorizationMiddlewareTestAssert(
            is_array($payload)
            && ($payload['error']['code'] ?? null)
                === 'AUTHENTICATION_REQUIRED',
            'AJAX authorization failure uses the standard JSON error contract.'
        );
    }
} finally {
    if ($sessionUserId === null) {
        \App\Core\Session::forget('auth.user_id');
    } else {
        \App\Core\Session::put(
            'auth.user_id',
            $sessionUserId
        );
    }
}