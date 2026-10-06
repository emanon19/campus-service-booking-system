<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Role;
use App\Policies\AuthorizationContext;
use App\Policies\UserPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

function assertUserPolicySame(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    assert(
        $expected === $actual,
        $message
        . ' — expected: '
        . var_export($expected, true)
        . ', actual: '
        . var_export($actual, true)
    );

    echo "PASS: {$message}\n";
}

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$policy = new UserPolicy(
    $authorizationService
);

$admin = $roleRepository->findByName(
    Role::ADMIN
);

$user = $roleRepository->findByName(
    Role::USER
);

assertUserPolicySame(
    true,
    $admin !== null,
    'Admin role exists'
);

assertUserPolicySame(
    true,
    $user !== null,
    'User role exists'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
            'resource_type' => 'user',
            'resource_id' => 1,
        ])
    ),
    'Admin can view users'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'create',
            'resource_type' => 'user',
        ])
    ),
    'Admin can create users'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'update',
            'resource_type' => 'user',
            'resource_id' => 2,
        ])
    ),
    'Admin can update users'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'delete',
            'resource_type' => 'user',
            'resource_id' => 2,
        ])
    ),
    'Admin can delete users'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'user',
            'resource_id' => 4,
        ])
    ),
    'User can view own account'
);

assertUserPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'user',
            'resource_id' => 4,
        ])
    ),
    'User can update own account'
);

assertUserPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'user',
            'resource_id' => 5,
        ])
    ),
    'User cannot view another user without permission'
);

assertUserPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'user',
            'resource_id' => 5,
        ])
    ),
    'User cannot update another user without permission'
);

assertUserPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'create',
            'resource_type' => 'user',
        ])
    ),
    'User cannot create users without permission'
);

assertUserPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'delete',
            'resource_type' => 'user',
            'resource_id' => 4,
        ])
    ),
    'User cannot delete own account'
);

assertUserPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'unknown',
            'resource_type' => 'user',
            'resource_id' => 4,
        ])
    ),
    'Unknown user policy action is denied'
);

echo "User policy tests completed.\n";