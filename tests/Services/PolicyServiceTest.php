<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Result;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Policies\AdminPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\PermissionRepository;
use App\Repositories\PolicyRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\PolicyService;
use App\Validators\PolicyValidator;

$authorizationService = new AuthorizationService(
    new RoleRepository(),
    new PermissionRepository()
);

$service = new PolicyService(
    new PolicyRepository(),
    new PolicyValidator(),
    new PolicyEngine(),
    new AdminPolicy($authorizationService)
);

$userId = 1;

$policyKey = 'test_policy_' . bin2hex(random_bytes(6));

$created = $service->create(
    $userId,
    [
        'policy_key' => $policyKey,
        'policy_value' => '10',
        'description' => 'Policy service test.',
        'is_active' => true,
    ]
);

if ($created->getId() === null) {
    throw new RuntimeException(
        'Created policy must have an ID.'
    );
}

echo "PASS: Policy service creates policies." . PHP_EOL;

$found = $service->find(
    $userId,
    $created->getId()
);

if ($found->getPolicyKey() !== $policyKey) {
    throw new RuntimeException(
        'Created policy could not be retrieved.'
    );
}

echo "PASS: Policy service finds policies." . PHP_EOL;

$foundByKey = $service->findByKey(
    $userId,
    $policyKey
);

if ($foundByKey->getId() !== $created->getId()) {
    throw new RuntimeException(
        'Policy could not be found by key.'
    );
}

echo "PASS: Policy service finds policies by key." . PHP_EOL;

$updated = $service->update(
    $userId,
    $created->getId(),
    [
        'policy_key' => $policyKey,
        'policy_value' => '20',
        'description' => 'Updated policy service test.',
        'is_active' => true,
    ]
);

if ($updated->getPolicyValue() !== '20') {
    throw new RuntimeException(
        'Policy was not updated.'
    );
}

echo "PASS: Policy service updates policies." . PHP_EOL;

$deactivated = $service->deactivate(
    $userId,
    $created->getId()
);

if ($deactivated->isActive()) {
    throw new RuntimeException(
        'Policy was not deactivated.'
    );
}

echo "PASS: Policy service deactivates policies." . PHP_EOL;

$activated = $service->activate(
    $userId,
    $created->getId()
);

if (!$activated->isActive()) {
    throw new RuntimeException(
        'Policy was not activated.'
    );
}

echo "PASS: Policy service activates policies." . PHP_EOL;

try {
    $service->create(
        $userId,
        [
            'policy_key' => $policyKey,
            'policy_value' => '30',
            'is_active' => true,
        ]
    );

    throw new RuntimeException(
        'Duplicate policy key should be rejected.'
    );
} catch (ConflictException) {
    echo "PASS: Duplicate policy keys are rejected." . PHP_EOL;
}

try {
    $service->find(
        $userId,
        0
    );

    throw new RuntimeException(
        'Invalid policy ID should be rejected.'
    );
} catch (NotFoundException) {
    echo "PASS: Invalid policy IDs are rejected." . PHP_EOL;
}

$service->delete(
    $userId,
    $created->getId()
);

try {
    $service->find(
        $userId,
        $created->getId()
    );

    throw new RuntimeException(
        'Deleted policy should not be found.'
    );
} catch (NotFoundException) {
    echo "PASS: Policy service deletes policies." . PHP_EOL;
}

$result = $service->execute([
    'operation' => 'list',
    'user_id' => $userId,
]);

if (!$result instanceof Result || !$result->isSuccess()) {
    throw new RuntimeException(
        'Policy service execute() should return a successful Result.'
    );
}

echo "PASS: Policy service execute returns Result." . PHP_EOL;

echo "PASS: Policy service tests." . PHP_EOL;