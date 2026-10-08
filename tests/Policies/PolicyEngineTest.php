<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Exceptions\BusinessRuleException;
use App\Policies\AuthorizationContext;
use App\Policies\Policy;
use App\Policies\PolicyDecision;
use App\Policies\PolicyEngine;

$engine = new PolicyEngine();

$allowPolicy = new class implements Policy {
    public function check(array $context): bool
    {
        return true;
    }
};

$denyPolicy = new class implements Policy {
    public function check(array $context): bool
    {
        return false;
    }
};

$context = new AuthorizationContext(
    1,
    'evaluate',
    'booking'
);

$decision = $engine->evaluate(
    $allowPolicy,
    [
        'user_id' => $context->userId(),
        'action' => $context->action(),
        'resource_type' => $context->resourceType(),
    ]
);

if (!$decision instanceof PolicyDecision) {
    throw new RuntimeException(
        'PolicyEngine::evaluate() must return a PolicyDecision.'
    );
}

if (!$decision->allowed()) {
    throw new RuntimeException(
        'PolicyEngine must allow an approved policy decision.'
    );
}

echo "PASS: Policy engine allows approved policies." . PHP_EOL;

$deniedDecision = $engine->evaluate(
    $denyPolicy,
    [
        'user_id' => $context->userId(),
        'action' => $context->action(),
        'resource_type' => $context->resourceType(),
    ]
);

if ($deniedDecision->allowed()) {
    throw new RuntimeException(
        'PolicyEngine must deny a rejected policy decision.'
    );
}

echo "PASS: Policy engine denies rejected policies." . PHP_EOL;

if (!$engine->check(
    $allowPolicy,
    [
        'user_id' => $context->userId(),
        'action' => $context->action(),
        'resource_type' => $context->resourceType(),
    ]
)) {
    throw new RuntimeException(
        'PolicyEngine::check() must return true for an allowed policy.'
    );
}

echo "PASS: Policy engine check returns true for allowed policies." . PHP_EOL;

if ($engine->check(
    $denyPolicy,
    [
        'user_id' => $context->userId(),
        'action' => $context->action(),
        'resource_type' => $context->resourceType(),
    ]
)) {
    throw new RuntimeException(
        'PolicyEngine::check() must return false for a denied policy.'
    );
}

echo "PASS: Policy engine check returns false for denied policies." . PHP_EOL;

$thrown = false;

try {
    $engine->enforce(
        $denyPolicy,
        [
            'user_id' => $context->userId(),
            'action' => $context->action(),
            'resource_type' => $context->resourceType(),
        ]
    );
} catch (BusinessRuleException) {
    $thrown = true;
}

if (!$thrown) {
    throw new RuntimeException(
        'PolicyEngine::enforce() must throw BusinessRuleException when denied.'
    );
}

echo "PASS: Policy engine enforce throws on denied policies." . PHP_EOL;

$engine->enforce(
    $allowPolicy,
    [
        'user_id' => $context->userId(),
        'action' => $context->action(),
        'resource_type' => $context->resourceType(),
    ]
);

echo "PASS: Policy engine enforce allows approved policies." . PHP_EOL;

echo "PASS: Policy engine tests." . PHP_EOL;