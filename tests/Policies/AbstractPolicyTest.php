<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Policies\AbstractPolicy;
use App\Policies\AuthorizationContext;

final class TestPolicy extends AbstractPolicy
{
    public function can(
        AuthorizationContext $context
    ): bool {
        return $context->userId() === 10
            && $context->action() === 'view';
    }
}

function assertAbstractPolicySame(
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

$policy = new TestPolicy();

assertAbstractPolicySame(
    true,
    $policy->check([
        'user_id' => 10,
        'action' => 'view',
    ]),
    'Abstract policy check delegates to can'
);

assertAbstractPolicySame(
    false,
    $policy->check([
        'user_id' => 10,
        'action' => 'delete',
    ]),
    'Abstract policy denies unauthorized action'
);

assertAbstractPolicySame(
    false,
    $policy->can(
        AuthorizationContext::fromArray([
            'user_id' => 20,
            'action' => 'view',
        ])
    ),
    'Policy can() receives authorization context'
);

echo "Abstract policy tests completed.\n";