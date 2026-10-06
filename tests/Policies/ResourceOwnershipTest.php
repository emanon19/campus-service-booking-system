<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use App\Policies\ResourceOwnership;

function assertResourceOwnershipSame(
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

$ownedContext = AuthorizationContext::fromArray([
    'user_id' => 4,
    'action' => 'update',
    'resource_type' => 'booking',
    'resource_id' => 10,
    'attributes' => [
        'owner_id' => 4,
    ],
]);

assertResourceOwnershipSame(
    true,
    ResourceOwnership::isOwner($ownedContext),
    'Owner can access owned resource'
);

$foreignContext = AuthorizationContext::fromArray([
    'user_id' => 4,
    'action' => 'update',
    'resource_type' => 'booking',
    'resource_id' => 11,
    'attributes' => [
        'owner_id' => 5,
    ],
]);

assertResourceOwnershipSame(
    false,
    ResourceOwnership::isOwner($foreignContext),
    'User cannot access another users resource'
);

$missingOwnerContext = AuthorizationContext::fromArray([
    'user_id' => 4,
    'action' => 'update',
    'resource_type' => 'booking',
    'resource_id' => 12,
]);

assertResourceOwnershipSame(
    false,
    ResourceOwnership::isOwner($missingOwnerContext),
    'Missing ownership information denies access'
);

$managerContext = AuthorizationContext::fromArray([
    'user_id' => 2,
    'action' => 'update',
    'resource_type' => 'resource',
    'resource_id' => 20,
    'attributes' => [
        'manager_id' => 2,
    ],
]);

assertResourceOwnershipSame(
    true,
    ResourceOwnership::isInScope(
        $managerContext,
        'manager_id'
    ),
    'Manager scope is recognized'
);

$foreignManagerContext = AuthorizationContext::fromArray([
    'user_id' => 2,
    'action' => 'update',
    'resource_type' => 'resource',
    'resource_id' => 21,
    'attributes' => [
        'manager_id' => 3,
    ],
]);

assertResourceOwnershipSame(
    false,
    ResourceOwnership::isInScope(
        $foreignManagerContext,
        'manager_id'
    ),
    'Foreign manager scope is denied'
);

assertResourceOwnershipSame(
    false,
    ResourceOwnership::isInScope(
        $foreignManagerContext,
        'missing_scope'
    ),
    'Missing scope attribute is denied'
);

echo "Resource ownership tests completed.\n";