<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AdminPolicy;
use App\Policies\AuthorizationContext;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

function assertAdminPolicySame(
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

$authorizationService = new AuthorizationService(
    new RoleRepository(),
    new PermissionRepository()
);

$policy = new AdminPolicy(
    $authorizationService
);

assertAdminPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
        ])
    ),
    'Admin can access administrative view'
);

assertAdminPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'assign_role',
            'resource_type' => 'user',
            'resource_id' => 4,
            'attributes' => [
                'role_name' => 'supervisor',
            ],
        ])
    ),
    'Admin can assign supervisor role'
);

assertAdminPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'assign_role',
            'resource_type' => 'user',
            'resource_id' => 4,
            'attributes' => [
                'role_name' => 'user',
            ],
        ])
    ),
    'Admin can assign user role'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'assign_role',
            'resource_type' => 'user',
            'resource_id' => 4,
            'attributes' => [
                'role_name' => 'admin',
            ],
        ])
    ),
    'Admin cannot generically assign admin role'
);

assertAdminPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'remove_role',
            'resource_type' => 'user',
            'resource_id' => 4,
            'attributes' => [
                'role_name' => 'supervisor',
            ],
        ])
    ),
    'Admin can remove supervisor role'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'remove_role',
            'resource_type' => 'user',
            'resource_id' => 4,
            'attributes' => [
                'role_name' => 'admin',
            ],
        ])
    ),
    'Admin cannot generically remove admin role'
);

assertAdminPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'update_system_settings',
            'resource_type' => 'system_settings',
        ])
    ),
    'Admin can update system settings'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
        ])
    ),
    'Normal user cannot access administrative policy'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'assign_role',
            'resource_type' => 'user',
            'resource_id' => 5,
            'attributes' => [
                'role_name' => 'supervisor',
            ],
        ])
    ),
    'Normal user cannot assign roles'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'remove_role',
            'resource_type' => 'user',
            'resource_id' => 5,
            'attributes' => [
                'role_name' => 'supervisor',
            ],
        ])
    ),
    'Normal user cannot remove roles'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update_system_settings',
            'resource_type' => 'system_settings',
        ])
    ),
    'Normal user cannot update system settings'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'assign_role',
            'resource_type' => 'user',
            'resource_id' => 4,
        ])
    ),
    'Role assignment requires a role name'
);

assertAdminPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'delete_everything',
        ])
    ),
    'Unsupported administrative action is denied'
);

echo "Admin policy tests completed.\n";