<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use App\Policies\SupervisorPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

function assertSupervisorPolicySame(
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

$policy = new SupervisorPolicy(
    $authorizationService
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
            'resource_type' => 'approval',
            'resource_id' => 1,
        ])
    ),
    'Admin can view approval scope'
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'approve',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 2,
            ],
        ])
    ),
    'Admin can approve within supervisor scope'
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'reject',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 2,
            ],
        ])
    ),
    'Admin can reject within supervisor scope'
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'view',
            'resource_type' => 'approval',
            'resource_id' => 1,
        ])
    ),
    'Supervisor can view approvals'
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'approve',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 2,
            ],
        ])
    ),
    'Supervisor can approve within own scope'
);

assertSupervisorPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'reject',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 2,
            ],
        ])
    ),
    'Supervisor can reject within own scope'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'approve',
            'resource_type' => 'approval',
            'resource_id' => 2,
            'attributes' => [
                'supervisor_id' => 3,
            ],
        ])
    ),
    'Supervisor cannot approve outside own scope'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'reject',
            'resource_type' => 'approval',
            'resource_id' => 2,
            'attributes' => [
                'supervisor_id' => 3,
            ],
        ])
    ),
    'Supervisor cannot reject outside own scope'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'approve',
            'resource_type' => 'approval',
            'resource_id' => 1,
        ])
    ),
    'Supervisor cannot approve without supervisor scope'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'approval',
            'resource_id' => 1,
        ])
    ),
    'Normal user cannot access supervisor authorization'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'approve',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 4,
            ],
        ])
    ),
    'Normal user cannot approve'
);

assertSupervisorPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'delete',
            'resource_type' => 'approval',
            'resource_id' => 1,
            'attributes' => [
                'supervisor_id' => 2,
            ],
        ])
    ),
    'Unsupported supervisor action is denied'
);

echo "Supervisor policy tests completed.\n";