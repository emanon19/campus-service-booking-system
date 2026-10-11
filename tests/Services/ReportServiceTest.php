<?php

declare(strict_types=1);

use App\Core\Result;
use App\Repositories\ReportRepository;
use App\Services\ReportService;

$root = dirname(__DIR__, 2);

spl_autoload_register(
    static function (string $class) use ($root): void {
        $prefix = 'App\\';

        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $root . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }
);

$passed = 0;
$failed = 0;

/**
 * Run a test and report its result.
 *
 * @param string $name
 * @param callable(): void $test
 */
function runTest(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        $test();
        $passed++;
        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL;
    }
}

/**
 * Assert that a condition is true.
 *
 * @param bool $condition
 * @param string $message
 */
function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Assert the expected failure code.
 *
 * @param Result $result
 * @param string $expectedCode
 */
function assertFailureCode(Result $result, string $expectedCode): void
{
    assertTrue($result->isFailure(), 'Expected a failed Result.');
    assertTrue(
        $result->errorCode() === $expectedCode,
        sprintf(
            'Expected %s; received %s.',
            $expectedCode,
            $result->errorCode() ?? 'null'
        )
    );
}

/*
 * Invalid-input tests must not initialize the database connection.
 * ReportRepository is left unconstructed because these cases return
 * before any repository method can be called.
 */
$repository = (new ReflectionClass(ReportRepository::class))
    ->newInstanceWithoutConstructor();

$service = new ReportService($repository);

runTest('Missing report type is rejected', static function () use ($service): void {
    assertFailureCode(
        $service->execute(),
        'INVALID_REPORT_TYPE'
    );
});

runTest('Non-string report type is rejected', static function () use ($service): void {
    assertFailureCode(
        $service->execute(['type' => 123]),
        'INVALID_REPORT_TYPE'
    );
});

runTest('Unknown report type is rejected', static function () use ($service): void {
    assertFailureCode(
        $service->execute(['type' => 'unknown']),
        'INVALID_REPORT_TYPE'
    );
});

runTest('Non-array filters are rejected', static function () use ($service): void {
    assertFailureCode(
        $service->execute([
            'type' => 'bookings',
            'filters' => 'invalid',
        ]),
        'INVALID_REPORT_FILTERS'
    );
});

echo PHP_EOL;
echo sprintf("Result: %d passed, %d failed.", $passed, $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);