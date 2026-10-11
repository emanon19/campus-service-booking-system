<?php

declare(strict_types=1);

use App\Events\PolicyActivated;
use App\Events\PolicyCreated;
use App\Events\PolicyDeactivated;
use App\Events\PolicyDeleted;
use App\Events\PolicyUpdated;
use App\Models\Policy;

require dirname(__DIR__) . '/bootstrap.php';

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;

/**
 * @param string $name Test name.
 * @param callable(): void $callback Test callback.
 */
$test = static function (
    string $name,
    callable $callback
) use (&$passed, &$failed): void {
    try {
        $callback();
        ++$passed;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        ++$failed;
        echo "[FAIL] {$name}: {$exception->getMessage()}" . PHP_EOL;
    }
};

/**
 * @param bool $condition Condition to verify.
 * @param string $message Failure message.
 */
$assert = static function (
    bool $condition,
    string $message = 'Assertion failed.'
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

/**
 * @param string $relativePath Project-relative file path.
 */
$readSource = static function (string $relativePath) use ($root): string {
    $path = $root . DIRECTORY_SEPARATOR . $relativePath;

    if (!is_file($path)) {
        throw new RuntimeException(
            "Required file does not exist: {$relativePath}"
        );
    }

    $source = file_get_contents($path);

    if ($source === false) {
        throw new RuntimeException(
            "Could not read file: {$relativePath}"
        );
    }

    return $source;
};

$policy = static fn (
    bool $active = true,
    string $value = '2'
): Policy => new Policy(
    42,
    'booking.max_slots_per_week',
    $value,
    'Maximum booking slots per week',
    $active,
    '2026-10-01 10:00:00+07',
    '2026-10-02 10:00:00+07'
);

$test('Policy created event includes policy and actor IDs', static function () use (
    $policy,
    $assert
): void {
    $payload = (new PolicyCreated($policy(), 7))->payload();

    $assert($payload['policy_id'] === 42);
    $assert($payload['actor_id'] === 7);
    $assert($payload['policy']['id'] === 42);
    $assert($payload['policy']['policy_key'] === 'booking.max_slots_per_week');
});

$test('Policy updated event preserves before and after snapshots', static function () use (
    $policy,
    $assert
): void {
    $before = $policy();
    $after = $policy(value: '3');

    $payload = (new PolicyUpdated($before, $after, 7))->payload();

    $assert($payload['policy_id'] === 42);
    $assert($payload['actor_id'] === 7);
    $assert($payload['before']['policy_value'] === '2');
    $assert($payload['after']['policy_value'] === '3');
});

$test('Policy deleted event retains the deleted policy snapshot', static function () use (
    $policy,
    $assert
): void {
    $payload = (new PolicyDeleted($policy(), 7))->payload();

    $assert($payload['policy_id'] === 42);
    $assert($payload['actor_id'] === 7);
    $assert($payload['policy']['policy_key'] === 'booking.max_slots_per_week');
});

$test('Policy activation event records the active-state transition', static function () use (
    $policy,
    $assert
): void {
    $payload = (new PolicyActivated(
        $policy(false),
        $policy(true),
        7
    ))->payload();

    $assert($payload['before']['is_active'] === false);
    $assert($payload['after']['is_active'] === true);
    $assert($payload['actor_id'] === 7);
});

$test('Policy deactivation event records the active-state transition', static function () use (
    $policy,
    $assert
): void {
    $payload = (new PolicyDeactivated(
        $policy(true),
        $policy(false),
        7
    ))->payload();

    $assert($payload['before']['is_active'] === true);
    $assert($payload['after']['is_active'] === false);
    $assert($payload['actor_id'] === 7);
});

$test('Policy service dispatches every mutation event', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('app/Services/PolicyService.php');

    foreach (
        [
            'new PolicyCreated($created, $userId)',
            'new PolicyUpdated($before, $updated, $userId)',
            'new PolicyDeleted($policy, $userId)',
            'new PolicyActivated($before, $updated, $userId)',
            'new PolicyDeactivated($before, $updated, $userId)',
        ] as $eventConstruction
    ) {
        $assert(
            str_contains($source, $eventConstruction),
            "Missing policy lifecycle event: {$eventConstruction}"
        );
    }
});

$test('Critical audit dispatch happens before commit and non-critical dispatch after commit', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('app/Services/PolicyService.php');

    $assert(
        str_contains($source, '$this->eventDispatcher->dispatchCritical($event)'),
        'Critical observers must run before the transaction commits.'
    );

    $assert(
        str_contains($source, '$this->transaction()->afterCommit('),
        'Non-critical observers must be scheduled after commit.'
    );

    $assert(
        str_contains($source, '$this->eventDispatcher?->dispatchNonCritical($event)'),
        'Non-critical observer dispatch is missing.'
    );
});

$test('Application registers all policy audit events', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('public/index.php');

    foreach (
        [
            'PolicyCreated::class',
            'PolicyUpdated::class',
            'PolicyActivated::class',
            'PolicyDeactivated::class',
            'PolicyDeleted::class',
        ] as $registration
    ) {
        $assert(
            str_contains($source, $registration),
            "Missing policy event registration: {$registration}"
        );
    }

    $assert(
        str_contains($source, 'new Transaction(),')
            && str_contains($source, '$eventDispatcher')
            && str_contains($source, '$policyService = new PolicyService('),
        'PolicyService must receive the transaction and event dispatcher.'
    );
});

$test('Policy audit snapshots redact values for sensitive policy keys', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('app/Observers/AuditLogObserver.php');

    $assert(
        str_contains($source, 'private function policySnapshot(array $data): array'),
        'Policy snapshot sanitizer is missing.'
    );

    foreach (
        [
            'password',
            'secret',
            'token',
            'credential',
            'csrf',
            'hash',
        ] as $sensitiveTerm
    ) {
        $assert(
            str_contains($source, $sensitiveTerm),
            "Sensitive policy-key handling is missing: {$sensitiveTerm}"
        );
    }

    $assert(
        str_contains($source, "'[REDACTED]'"),
        'Sensitive policy values must be redacted.'
    );
});

echo PHP_EOL;
echo sprintf(
    "Results: %d passed, %d failed.%s",
    $passed,
    $failed,
    PHP_EOL
);

exit($failed === 0 ? 0 : 1);