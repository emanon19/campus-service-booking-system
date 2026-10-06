<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AuthorizationContext;
use InvalidArgumentException;

function assertAuthorizationContextSame(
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

$context = new AuthorizationContext(
    userId: 10,
    action: 'update',
    resourceType: 'resource',
    resourceId: 25,
    resource: ['id' => 25],
    attributes: [
        'owner_id' => 10,
        'scope' => 'managed',
    ]
);

assertAuthorizationContextSame(
    10,
    $context->userId(),
    'Authorization context stores user ID'
);

assertAuthorizationContextSame(
    'update',
    $context->action(),
    'Authorization context stores action'
);

assertAuthorizationContextSame(
    'resource',
    $context->resourceType(),
    'Authorization context stores resource type'
);

assertAuthorizationContextSame(
    25,
    $context->resourceId(),
    'Authorization context stores resource ID'
);

assertAuthorizationContextSame(
    ['id' => 25],
    $context->resource(),
    'Authorization context stores resource'
);

assertAuthorizationContextSame(
    'managed',
    $context->attribute('scope'),
    'Authorization context provides attributes'
);

assertAuthorizationContextSame(
    'fallback',
    $context->attribute('missing', 'fallback'),
    'Authorization context supports attribute defaults'
);

$fromArray = AuthorizationContext::fromArray([
    'user_id' => 15,
    'action' => 'view',
    'resource_type' => 'booking',
    'resource_id' => 50,
    'resource' => ['id' => 50],
    'attributes' => [
        'owner_id' => 15,
    ],
]);

assertAuthorizationContextSame(
    15,
    $fromArray->userId(),
    'Authorization context can be created from an array'
);

assertAuthorizationContextSame(
    'view',
    $fromArray->action(),
    'Array context preserves action'
);

assertAuthorizationContextSame(
    'booking',
    $fromArray->resourceType(),
    'Array context preserves resource type'
);

assertAuthorizationContextSame(
    50,
    $fromArray->resourceId(),
    'Array context preserves resource ID'
);

$invalidUserIdThrown = false;

try {
    new AuthorizationContext(
        userId: 0,
        action: 'view'
    );
} catch (InvalidArgumentException) {
    $invalidUserIdThrown = true;
}

assertAuthorizationContextSame(
    true,
    $invalidUserIdThrown,
    'Authorization context rejects invalid user ID'
);

$invalidActionThrown = false;

try {
    new AuthorizationContext(
        userId: 10,
        action: ''
    );
} catch (InvalidArgumentException) {
    $invalidActionThrown = true;
}

assertAuthorizationContextSame(
    true,
    $invalidActionThrown,
    'Authorization context rejects empty action'
);

$invalidArrayThrown = false;

try {
    AuthorizationContext::fromArray([
        'action' => 'view',
    ]);
} catch (InvalidArgumentException) {
    $invalidArrayThrown = true;
}

assertAuthorizationContextSame(
    true,
    $invalidArrayThrown,
    'Authorization context rejects missing user ID'
);

echo "Authorization context tests completed.\n";