<?php

declare(strict_types=1);

use App\Events\ResourceActivated;
use App\Events\ResourceCreated;
use App\Events\ResourceDeactivated;
use App\Events\ResourceUpdated;
use App\Models\Resource;

require dirname(__DIR__) . '/bootstrap.php';

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;

/**
 * @param string $name Test name.
 * @param callable(): void $test Test callback.
 */
$test = static function (string $name, callable $test) use (
    &$passed,
    &$failed
): void {
    try {
        $test();
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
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
        throw new RuntimeException("Required file does not exist: {$relativePath}");
    }

    $source = file_get_contents($path);

    if ($source === false) {
        throw new RuntimeException("Could not read file: {$relativePath}");
    }

    return $source;
};

$resource = static fn (
    bool $active = true,
    string $name = 'Study Room A'
): Resource => new Resource(
    15,
    2,
    3,
    $name,
    'SR-A',
    'Study room',
    8,
    'available',
    $active
);

$test('Resource created event includes resource and actor IDs', static function () use (
    $resource,
    $assert
): void {
    $payload = (new ResourceCreated($resource(), 7))->payload();

    $assert($payload['resource_id'] === 15);
    $assert($payload['actor_id'] === 7);
    $assert($payload['resource']['id'] === 15);
});

$test('Resource updated event preserves before and after snapshots', static function () use (
    $resource,
    $assert
): void {
    $before = $resource();
    $after = $resource(name: 'Study Room B');

    $payload = (new ResourceUpdated($before, $after, 7))->payload();

    $assert($payload['before']['name'] === 'Study Room A');
    $assert($payload['after']['name'] === 'Study Room B');
    $assert($payload['resource_id'] === 15);
});

$test('Resource activation event records active-state transition', static function () use (
    $resource,
    $assert
): void {
    $payload = (new ResourceActivated(
        $resource(false),
        $resource(true),
        7
    ))->payload();

    $assert($payload['before']['is_active'] === false);
    $assert($payload['after']['is_active'] === true);
});

$test('Resource deactivation event records active-state transition', static function () use (
    $resource,
    $assert
): void {
    $payload = (new ResourceDeactivated(
        $resource(true),
        $resource(false),
        7
    ))->payload();

    $assert($payload['before']['is_active'] === true);
    $assert($payload['after']['is_active'] === false);
});

$test('Resource service dispatches all four lifecycle events', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('app/Services/ResourceService.php');

    foreach (
        [
            'new ResourceCreated($created, $userId)',
            'new ResourceUpdated($before, $updated, $userId)',
            'new ResourceActivated($before, $updated, $userId)',
            'new ResourceDeactivated($before, $updated, $userId)',
        ] as $eventConstruction
    ) {
        $assert(
            str_contains($source, $eventConstruction),
            "Missing resource lifecycle event: {$eventConstruction}"
        );
    }
});

$test('Application registers all resource audit events', static function () use (
    $readSource,
    $assert
): void {
    $source = $readSource('public/index.php');

    foreach (
        [
            'ResourceCreated::class',
            'ResourceUpdated::class',
            'ResourceActivated::class',
            'ResourceDeactivated::class',
        ] as $registration
    ) {
        $assert(
            str_contains($source, $registration),
            "Missing resource event registration: {$registration}"
        );
    }
});

echo PHP_EOL;
echo sprintf("Results: %d passed, %d failed.%s", $passed, $failed, PHP_EOL);

exit($failed === 0 ? 0 : 1);