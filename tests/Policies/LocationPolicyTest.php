<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use App\Policies\LocationPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

function assertLocationPolicySame(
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

$policy = new LocationPolicy(
    $authorizationService
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Admin can view locations'
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'create',
            'resource_type' => 'location',
        ])
    ),
    'Admin can create locations'
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'update',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Admin can update locations'
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'delete',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Admin can delete locations'
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'User can view locations'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'create',
            'resource_type' => 'location',
        ])
    ),
    'User cannot create locations without permission'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'User cannot update locations without permission'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'delete',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'User cannot delete locations without permission'
);

assertLocationPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'view',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Supervisor can view locations'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'create',
            'resource_type' => 'location',
        ])
    ),
    'Supervisor cannot create locations without permission'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'update',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Supervisor cannot update locations without permission'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'delete',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Supervisor cannot delete locations without permission'
);

assertLocationPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'unknown',
            'resource_type' => 'location',
            'resource_id' => 1,
        ])
    ),
    'Unknown location policy action is denied'
);

echo "Location policy tests completed.\n";
