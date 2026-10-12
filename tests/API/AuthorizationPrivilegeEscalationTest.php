<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthorizationException;
use App\Policies\AdminPolicy;
use App\Policies\AuthorizationContext;
use App\Policies\BookingPolicy;
use App\Policies\ResourcePolicy;
use App\Policies\UserPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\AuthorizationService;

use App\Policies\BookingLimitPolicy;
use App\Repositories\BookingRepository;
use App\Repositories\PolicyRepository;
use App\Repositories\ResourceRepository;

function authorizationPrivilegeEscalationAssert(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo 'PASS: ' . $message . PHP_EOL;
}

/**
 * Create a request for an authorization security test.
 *
 * @param string $uri Request URI.
 * @return Request HTTP request.
 */
function authorizationPrivilegeEscalationRequest(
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

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();
$userRepository = new UserRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$userPolicy = new UserPolicy($authorizationService);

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

$adminPolicy = new AdminPolicy($authorizationService);

$previousUserId = Session::get(
    'auth.user_id'
);

try {
    Session::put(
        'auth.user_id',
        4
    );

    authorizationPrivilegeEscalationAssert(
        !$authorizationService->hasRole(
            4,
            'admin'
        ),
        'Normal user does not have the admin role.'
    );

    authorizationPrivilegeEscalationAssert(
        !$authorizationService->hasPermission(
            4,
            'users.manage'
        ),
        'Normal user does not have users.manage.'
    );

    authorizationPrivilegeEscalationAssert(
        !$authorizationService->hasPermission(
            4,
            'roles.manage'
        ),
        'Normal user does not have roles.manage.'
    );

    authorizationPrivilegeEscalationAssert(
        !$authorizationService->hasPermission(
            4,
            'permissions.manage'
        ),
        'Normal user does not have permissions.manage.'
    );

    $assignAdminContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'assign_role',
        'resource_type' => 'role',
        'attributes' => [
            'role_name' => 'admin',
            'target_user_id' => 5,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$adminPolicy->can(
            $assignAdminContext
        ),
        'Normal user cannot assign admin role.'
    );

    $grantPermissionContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'grant_permission',
        'resource_type' => 'permission',
        'attributes' => [
            'permission' => 'users.manage',
            'target_user_id' => 5,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$adminPolicy->can(
            $grantPermissionContext
        ),
        'Normal user cannot grant privileged permissions.'
    );

    $deleteUserContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'delete',
        'resource_type' => 'user',
        'resource_id' => 5,
    ]);

    authorizationPrivilegeEscalationAssert(
        !$userPolicy->can(
            $deleteUserContext
        ),
        'Normal user cannot delete another user.'
    );

    $updateOtherUserContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'update',
        'resource_type' => 'user',
        'resource_id' => 5,
    ]);

    authorizationPrivilegeEscalationAssert(
        !$userPolicy->can(
            $updateOtherUserContext
        ),
        'Normal user cannot modify another user.'
    );

    $viewOtherBookingContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'view',
        'resource_type' => 'booking',
        'resource_id' => 5,
        'attributes' => [
            'owner_id' => 5,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$bookingPolicy->can(
            $viewOtherBookingContext
        ),
        'Normal user cannot read another user booking.'
    );

    $updateOtherBookingContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'update',
        'resource_type' => 'booking',
        'resource_id' => 5,
        'attributes' => [
            'owner_id' => 5,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$bookingPolicy->can(
            $updateOtherBookingContext
        ),
        'Normal user cannot modify another user booking.'
    );

    $cancelOtherBookingContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'cancel',
        'resource_type' => 'booking',
        'resource_id' => 5,
        'attributes' => [
            'owner_id' => 5,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$bookingPolicy->can(
            $cancelOtherBookingContext
        ),
        'Normal user cannot cancel another user booking.'
    );

    $deleteResourceContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'delete',
        'resource_type' => 'resource',
        'resource_id' => 5,
    ]);

    authorizationPrivilegeEscalationAssert(
        !$resourcePolicy->can(
            $deleteResourceContext
        ),
        'Normal user cannot delete a resource without resources.delete.'
    );

    $updateResourceContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'update',
        'resource_type' => 'resource',
        'resource_id' => 5,
    ]);

    authorizationPrivilegeEscalationAssert(
        !$resourcePolicy->can(
            $updateResourceContext
        ),
        'Normal user cannot update a resource without resources.update.'
    );

    $selfEscalationContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'assign_role',
        'resource_type' => 'user',
        'resource_id' => 4,
        'attributes' => [
            'role_name' => 'admin',
            'target_user_id' => 4,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$adminPolicy->can(
            $selfEscalationContext
        ),
        'Normal user cannot grant admin role to themselves.'
    );

    $selfPermissionEscalationContext = AuthorizationContext::fromArray([
        'user_id' => 4,
        'action' => 'grant_permission',
        'resource_type' => 'user',
        'resource_id' => 4,
        'attributes' => [
            'permission' => 'system_settings.update',
            'target_user_id' => 4,
        ],
    ]);

    authorizationPrivilegeEscalationAssert(
        !$adminPolicy->can(
            $selfPermissionEscalationContext
        ),
        'Normal user cannot grant privileged permissions to themselves.'
    );

    $maliciousRequest = authorizationPrivilegeEscalationRequest(
        '/api/admin/users/1'
    );

    authorizationPrivilegeEscalationAssert(
        $maliciousRequest->method() === 'GET',
        'Security test request is normalized correctly.'
    );

    authorizationPrivilegeEscalationAssert(
        $maliciousRequest->routePath() === '/api/admin/users/1',
        'Privileged route cannot be confused with an authorized user route.'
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