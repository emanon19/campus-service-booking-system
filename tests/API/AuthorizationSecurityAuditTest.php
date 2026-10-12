<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\ExceptionHandler;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\Role;
use App\Policies\AdminPolicy;
use App\Policies\AuthorizationContext;
use App\Policies\BookingPolicy;
use App\Policies\ResourcePolicy;
use App\Policies\UserPolicy;
use App\Policies\BookingLimitPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;
use App\Services\AuthorizationService;

use App\Repositories\BookingRepository;
use App\Repositories\PolicyRepository;

use App\Repositories\ResourceRepository;

function authorizationSecurityAuditAssert(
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

/**
 * Create a JSON API request for the security audit.
 *
 * @param string $uri Request URI.
 * @return Request HTTP request.
 */
function authorizationSecurityAuditRequest(
    string $uri
): Request {
    $server = $_SERVER;

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    try {
        return new Request();
    } finally {
        $_SERVER = $server;
    }
}

/**
 * Convert an exception into its API response.
 *
 * @param \Throwable $exception Exception to handle.
 * @param Request $request API request.
 * @return \App\Core\Response API error response.
 */
function authorizationSecurityAuditResponse(
    \Throwable $exception,
    Request $request
): \App\Core\Response {
    return (new ExceptionHandler())->handle(
        $exception,
        $request
    );
}

$roleRepository = new RoleRepository();

$permissionRepository = new PermissionRepository();

$userRepository = new UserRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$authService = new AuthService(
    $userRepository,
    new PasswordHasher()
);

$authMiddleware = new AuthMiddleware(
    $authService
);

$adminRoleMiddleware = new RoleMiddleware(
    $authorizationService,
    [Role::ADMIN]
);

$systemSettingsMiddleware = new PermissionMiddleware(
    $authorizationService,
    ['system_settings.update']
);

$userPolicy = new UserPolicy(
    $authorizationService
);

$bookingLimitPolicy = new BookingLimitPolicy(
    new PolicyRepository(),
    new BookingRepository()
);

$bookingPolicy = new BookingPolicy(
    $authorizationService,
    $bookingLimitPolicy
);

$resourcePolicy = new ResourcePolicy(
    $authorizationService,
    new ResourceRepository()
);

$adminPolicy = new AdminPolicy(
    $authorizationService
);

$router = new Router();

$router->get(
    '/api/security/auth-required',
    static function (
        Request $request
    ): array {
        return [
            'authorized' => true,
        ];
    },
    [
        $authMiddleware,
    ]
);

$router->get(
    '/api/security/admin-required',
    static function (
        Request $request
    ): array {
        return [
            'authorized' => true,
        ];
    },
    [
        $authMiddleware,
        $adminRoleMiddleware,
    ]
);

$router->get(
    '/api/security/settings-required',
    static function (
        Request $request
    ): array {
        return [
            'authorized' => true,
        ];
    },
    [
        $authMiddleware,
        $systemSettingsMiddleware,
    ]
);

$previousUserId = Session::get(
    'auth.user_id'
);

try {
    Session::forget(
        'auth.user_id'
    );

    try {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $router->dispatch(
            $request
        );

        authorizationSecurityAuditAssert(
            false,
            'Unauthenticated requests cannot bypass AuthMiddleware.'
        );
    } catch (AuthenticationException $exception) {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $response = authorizationSecurityAuditResponse(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        authorizationSecurityAuditAssert(
            $response->statusCode() === 401,
            'Authentication bypass returns HTTP 401.'
        );

        authorizationSecurityAuditAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Authentication bypass returns JSON.'
        );

        authorizationSecurityAuditAssert(
            is_array($payload)
            && ($payload['success'] ?? null) === false,
            'Authentication bypass returns success=false.'
        );

        authorizationSecurityAuditAssert(
            ($payload['error']['code'] ?? null)
                === 'AUTHENTICATION_REQUIRED',
            'Authentication bypass returns AUTHENTICATION_REQUIRED.'
        );
    }

    Session::put(
        'auth.user_id',
        'invalid-user-id'
    );

    try {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $router->dispatch(
            $request
        );

        authorizationSecurityAuditAssert(
            false,
            'Malformed session user ID cannot bypass authentication.'
        );
    } catch (AuthenticationException $exception) {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $response = authorizationSecurityAuditResponse(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        authorizationSecurityAuditAssert(
            $response->statusCode() === 401,
            'Malformed session user ID returns HTTP 401.'
        );

        authorizationSecurityAuditAssert(
            ($payload['error']['code'] ?? null)
                === 'AUTHENTICATION_REQUIRED',
            'Malformed session user ID returns AUTHENTICATION_REQUIRED.'
        );

        authorizationSecurityAuditAssert(
            Session::get('auth.user_id') === null,
            'Invalid session user ID is removed.'
        );
    }

    Session::put(
        'auth.user_id',
        999999
    );

    try {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $router->dispatch(
            $request
        );

        authorizationSecurityAuditAssert(
            false,
            'Non-existent session user cannot bypass authentication.'
        );
    } catch (AuthenticationException $exception) {
        $request = authorizationSecurityAuditRequest(
            '/api/security/auth-required'
        );

        $response = authorizationSecurityAuditResponse(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        authorizationSecurityAuditAssert(
            $response->statusCode() === 401,
            'Non-existent session user returns HTTP 401.'
        );

        authorizationSecurityAuditAssert(
            ($payload['error']['code'] ?? null)
                === 'AUTHENTICATION_REQUIRED',
            'Non-existent session user returns AUTHENTICATION_REQUIRED.'
        );

        authorizationSecurityAuditAssert(
            Session::get('auth.user_id') === null,
            'Non-existent session user ID is removed.'
        );
    }

    Session::put(
        'auth.user_id',
        4
    );

    try {
        $request = authorizationSecurityAuditRequest(
            '/api/security/admin-required'
        );

        $router->dispatch(
            $request
        );

        authorizationSecurityAuditAssert(
            false,
            'Normal user cannot bypass admin role middleware.'
        );
    } catch (AuthorizationException $exception) {
        $request = authorizationSecurityAuditRequest(
            '/api/security/admin-required'
        );

        $response = authorizationSecurityAuditResponse(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        authorizationSecurityAuditAssert(
            $response->statusCode() === 403,
            'Role bypass returns HTTP 403.'
        );

        authorizationSecurityAuditAssert(
            ($payload['error']['code'] ?? null)
                === AuthorizationException::ERROR_INSUFFICIENT_ROLE,
            'Role bypass returns INSUFFICIENT_ROLE.'
        );

        authorizationSecurityAuditAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Role bypass returns JSON.'
        );
    }

    try {
        $request = authorizationSecurityAuditRequest(
            '/api/security/settings-required'
        );

        $router->dispatch(
            $request
        );

        authorizationSecurityAuditAssert(
            false,
            'Normal user cannot bypass permission middleware.'
        );
    } catch (AuthorizationException $exception) {
        $request = authorizationSecurityAuditRequest(
            '/api/security/settings-required'
        );

        $response = authorizationSecurityAuditResponse(
            $exception,
            $request
        );

        $payload = json_decode(
            (string) $response->content(),
            true
        );

        authorizationSecurityAuditAssert(
            $response->statusCode() === 403,
            'Permission bypass returns HTTP 403.'
        );

        authorizationSecurityAuditAssert(
            ($payload['error']['code'] ?? null)
                === AuthorizationException::ERROR_FORBIDDEN,
            'Permission bypass returns FORBIDDEN.'
        );

        authorizationSecurityAuditAssert(
            $response->headers()['Content-Type']
                === 'application/json; charset=UTF-8',
            'Permission bypass returns JSON.'
        );
    }

    $ownUserContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'view',
        'resource_type' => 'user',
        'resource_id' => 4,
    ]);

    authorizationSecurityAuditAssert(
        $userPolicy->can(
            $ownUserContext
        ),
        'User can access their own user resource.'
    );

    $otherUserContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'view',
        'resource_type' => 'user',
        'resource_id' => 5,
    ]);

    authorizationSecurityAuditAssert(
        !$userPolicy->can(
            $otherUserContext
        ),
        'User cannot access another user through an IDOR.'
    );

    $otherUserUpdateContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'update',
        'resource_type' => 'user',
        'resource_id' => 5,
    ]);

    authorizationSecurityAuditAssert(
        !$userPolicy->can(
            $otherUserUpdateContext
        ),
        'User cannot modify another user through an IDOR.'
    );

    $ownBookingContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'view',
        'resource_type' => 'booking',
        'resource_id' => 1,
        'attributes' => [
            'owner_id' => 4,
        ],
    ]);

    authorizationSecurityAuditAssert(
        $bookingPolicy->can(
            $ownBookingContext
        ),
        'User can access their own booking.'
    );

    $otherBookingContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'view',
        'resource_type' => 'booking',
        'resource_id' => 2,
        'attributes' => [
            'owner_id' => 5,
        ],
    ]);

    authorizationSecurityAuditAssert(
        !$bookingPolicy->can(
            $otherBookingContext
        ),
        'User cannot access another user booking through an IDOR.'
    );

    $otherBookingCancelContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'cancel',
        'resource_type' => 'booking',
        'resource_id' => 2,
        'attributes' => [
            'owner_id' => 5,
        ],
    ]);

    authorizationSecurityAuditAssert(
        !$bookingPolicy->can(
            $otherBookingCancelContext
        ),
        'User cannot cancel another user booking through an IDOR.'
    );

    $resourceUpdateContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'update',
        'resource_type' => 'resource',
        'resource_id' => 1,
    ]);

    authorizationSecurityAuditAssert(
        !$resourcePolicy->can(
            $resourceUpdateContext
        ),
        'Normal user cannot update a resource without resources.update permission.'
    );

    authorizationSecurityAuditAssert(
        !$authorizationService->hasPermission(
            4,
            'resources.update'
        ),
        'Normal user does not possess resources.update.'
    );

    $resourceDeleteContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'delete',
        'resource_type' => 'resource',
        'resource_id' => 1,
    ]);

    authorizationSecurityAuditAssert(
        !$resourcePolicy->can(
            $resourceDeleteContext
        ),
        'Normal user cannot delete a resource without resources.delete permission.'
    );

    authorizationSecurityAuditAssert(
        !$authorizationService->hasPermission(
            4,
            'resources.delete'
        ),
        'Normal user does not possess resources.delete.'
    );

    $assignAdminContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'assign_role',
        'resource_type' => 'role',
        'attributes' => [
            'role_name' => Role::ADMIN,
        ],
    ]);

    authorizationSecurityAuditAssert(
        !$adminPolicy->can(
            $assignAdminContext
        ),
        'Normal user cannot assign the admin role.'
    );

    $removeAdminContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'remove_role',
        'resource_type' => 'role',
        'attributes' => [
            'role_name' => Role::ADMIN,
        ],
    ]);

    authorizationSecurityAuditAssert(
        !$adminPolicy->can(
            $removeAdminContext
        ),
        'Normal user cannot remove the admin role.'
    );

    authorizationSecurityAuditAssert(
        !$authorizationService->hasPermission(
            4,
            'system_settings.update'
        ),
        'Normal user does not possess system_settings.update.'
    );

    authorizationSecurityAuditAssert(
        $authorizationService->hasPermission(
            1,
            'system_settings.update'
        ),
        'Admin possesses system_settings.update.'
    );

    authorizationSecurityAuditAssert(
        $authorizationService->hasRole(
            1,
            Role::ADMIN
        ),
        'Seeded admin has the admin role.'
    );

    authorizationSecurityAuditAssert(
        !$authorizationService->hasRole(
            4,
            Role::ADMIN
        ),
        'Normal user does not have the admin role.'
    );
} finally {
    if ($previousUserId === null) {
        Session::forget(
            'auth.user_id'
        );
    } else {
        Session::put(
            'auth.user_id',
            $previousUserId
        );
    }
}