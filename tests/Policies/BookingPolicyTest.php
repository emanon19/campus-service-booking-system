<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Resource;
use App\Models\ResourceType;
use App\Policies\AuthorizationContext;
use App\Policies\BookingLimitPolicy;
use App\Policies\BookingPolicy;
use App\Repositories\BookingRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\PolicyRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\ResourceTypeRepository;
use App\Repositories\RoleRepository;
use App\Repositories\TimeSlotRepository;
use App\Repositories\UserRepository;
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

$bookingLimitPolicy = new BookingLimitPolicy(
    new PolicyRepository(),
    new BookingRepository()
);

$policy = new BookingPolicy(
    $authorizationService,
    $bookingLimitPolicy
);

$userRepository = new UserRepository();

$admin = $userRepository->findByEmail('admin@campus.local');
$user = $userRepository->findByEmail('user1@campus.local');
$supervisor = $userRepository->findByEmail('supervisor1@campus.local');

if ($admin === null || $admin->getId() === null) {
    throw new RuntimeException(
        'Booking policy tests require the admin@campus.local user.'
    );
}

if ($user === null || $user->getId() === null) {
    throw new RuntimeException(
        'Booking policy tests require the user1@campus.local user.'
    );
}

if ($supervisor === null || $supervisor->getId() === null) {
    throw new RuntimeException(
        'Booking policy tests require the supervisor1@campus.local user.'
    );
}

$adminId = $admin->getId();
$userId = $user->getId();
$supervisorId = $supervisor->getId();

$resourceRepository = new ResourceRepository();
$resourceTypeRepository = new ResourceTypeRepository();
$timeSlotRepository = new TimeSlotRepository();

$resources = $resourceRepository->findActive();

$resource = null;

foreach ($resources as $candidate) {
    if ($candidate->getStatus() === 'available') {
        $resource = $candidate;
        break;
    }
}

if ($resource === null) {
    throw new RuntimeException(
        'Booking policy tests require an active available resource.'
    );
}

$resourceType = $resourceTypeRepository->findById(
    $resource->getResourceTypeId()
);

if ($resourceType === null) {
    throw new RuntimeException(
        'Booking policy tests require the resource type.'
    );
}

$timeSlots = $timeSlotRepository->findAll();

$nonPeakTimeSlot = null;

foreach ($timeSlots as $timeSlot) {
    if (
        !$timeSlot->isPeak()
        && $timeSlot->isActive()
    ) {
        $nonPeakTimeSlot = $timeSlot;
        break;
    }
}

if ($nonPeakTimeSlot === null) {
    throw new RuntimeException(
        'Booking policy tests require an active non-peak time slot.'
    );
}

$createAttributes = [
    'resource' => $resource,
    'resource_type' => $resourceType,
    'time_slot' => $nonPeakTimeSlot,
];

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $adminId,
            'action' => 'create',
            'resource_type' => 'booking',
            'attributes' => $createAttributes,
        ])
    ),
    'Admin can create an eligible booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'create',
            'resource_type' => 'booking',
            'attributes' => $createAttributes,
        ])
    ),
    'User can create an eligible booking'
);

$inactiveResource = new Resource(
    $resource->getId(),
    $resource->getResourceTypeId(),
    $resource->getLocationId(),
    $resource->getName(),
    $resource->getCode(),
    $resource->getDescription(),
    $resource->getCapacity(),
    $resource->getStatus(),
    false,
    $resource->getCreatedAt(),
    $resource->getUpdatedAt()
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'create',
            'resource_type' => 'booking',
            'attributes' => [
                'resource' => $inactiveResource,
                'resource_type' => $resourceType,
                'time_slot' => $nonPeakTimeSlot,
            ],
        ])
    ),
    'Inactive resource cannot be booked'
);

$unavailableResource = new Resource(
    $resource->getId(),
    $resource->getResourceTypeId(),
    $resource->getLocationId(),
    $resource->getName(),
    $resource->getCode(),
    $resource->getDescription(),
    $resource->getCapacity(),
    'maintenance',
    $resource->isActive(),
    $resource->getCreatedAt(),
    $resource->getUpdatedAt()
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'create',
            'resource_type' => 'booking',
            'attributes' => [
                'resource' => $unavailableResource,
                'resource_type' => $resourceType,
                'time_slot' => $nonPeakTimeSlot,
            ],
        ])
    ),
    'Unavailable resource cannot be booked'
);

$inactiveResourceType = new ResourceType(
    $resourceType->getId(),
    $resourceType->getName(),
    $resourceType->getDescription(),
    $resourceType->requiresApproval(),
    false,
    $resourceType->getCreatedAt(),
    $resourceType->getUpdatedAt()
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'create',
            'resource_type' => 'booking',
            'attributes' => [
                'resource' => $resource,
                'resource_type' => $inactiveResourceType,
                'time_slot' => $nonPeakTimeSlot,
            ],
        ])
    ),
    'Inactive resource type cannot be booked'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'User can view own booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'User can update own booking'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'cancel',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'User can cancel own booking'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => $supervisorId,
            ],
        ])
    ),
    'User cannot view another users booking without broader permission'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => $supervisorId,
            ],
        ])
    ),
    'User cannot update another users booking without broader permission'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'cancel',
            'resource_type' => 'booking',
            'resource_id' => 2,
            'attributes' => [
                'owner_id' => $supervisorId,
            ],
        ])
    ),
    'User cannot cancel another users booking without broader permission'
);

assertBookingPolicySame(
    true,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $supervisorId,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'Supervisor can view bookings'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $supervisorId,
            'action' => 'update',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'Supervisor cannot update bookings without ownership'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'approve',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'Booking policy does not authorize approval actions'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'unknown',
            'resource_type' => 'booking',
            'resource_id' => 1,
            'attributes' => [
                'owner_id' => $userId,
            ],
        ])
    ),
    'Unknown booking policy action is denied'
);

assertBookingPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => $userId,
            'action' => 'view',
            'resource_type' => 'booking',
            'resource_id' => 1,
        ])
    ),
    'Booking ownership cannot be inferred without owner ID'
);

echo "Booking policy tests completed.\n";
