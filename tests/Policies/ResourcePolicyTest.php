<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use App\Policies\ResourcePolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

/**
 * Assert that two resource policy results are identical.
 *
 * @param mixed $expected Expected policy result.
 * @param mixed $actual Actual policy result.
 * @param string $message Test description.
 */
function assertResourcePolicySame(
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

$policy = new ResourcePolicy(
    $authorizationService
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Admin can view resources'
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'create',
            'resource_type' => 'resource',
        ])
    ),
    'Admin can create resources'
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'update',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Admin can update resources'
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'delete',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Admin can delete resources'
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'User can view resources'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'create',
            'resource_type' => 'resource',
        ])
    ),
    'User cannot create resources without permission'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'User cannot update resources without permission'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'delete',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'User cannot delete resources without permission'
);

assertResourcePolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'view',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Supervisor can view resources'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'create',
            'resource_type' => 'resource',
        ])
    ),
    'Supervisor cannot create resources without permission'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'update',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Supervisor cannot update resources without scope'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'delete',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Supervisor cannot delete resources without scope'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'update',
            'resource_type' => 'resource',
            'resource_id' => 1,
            'manager_id' => 3,
        ])
    ),
    'User cannot update resources outside manager scope'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'delete',
            'resource_type' => 'resource',
            'resource_id' => 1,
            'supervisor_id' => 3,
        ])
    ),
    'User cannot delete resources outside supervisor scope'
);

assertResourcePolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'unknown',
            'resource_type' => 'resource',
            'resource_id' => 1,
        ])
    ),
    'Unknown resource policy action is denied'
);

echo "Resource policy tests completed.\n";