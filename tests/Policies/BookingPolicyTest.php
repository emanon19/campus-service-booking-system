<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use App\Policies\BookingPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

function assertBookingPolicySame(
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

$policy = new BookingPolicy(
    $authorizationService
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Admin can view bookings'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'create',
            'resource_type' => 'booking',
        ])
    ),
    'Admin can create bookings'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Admin can update bookings'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 1,
            'action' => 'cancel',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Admin can cancel bookings'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'User can view own booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'User can update own booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'cancel',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'User can cancel own booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'create',
            'resource_type' => 'booking',
        ])
    ),
    'User can create bookings'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => 5,
            ],
        ])
    ),
    'User cannot view another users booking without broader permission'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => 5,
            ],
        ])
    ),
    'User cannot update another users booking without broader permission'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'cancel',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => 5,
            ],
        ])
    ),
    'User cannot cancel another users booking without broader permission'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Supervisor can view bookings'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 2,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Supervisor cannot update bookings without update permission'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'approve',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Booking policy does not authorize approval actions'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'unknown',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => 4,
            ],
        ])
    ),
    'Unknown booking policy action is denied'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 4,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
        ])
    ),
    'Booking ownership cannot be inferred without owner ID'
);

echo "Booking policy tests completed.\n";