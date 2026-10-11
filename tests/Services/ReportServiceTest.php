<?php

declare(strict_types=1);

use App\Core\Result;
use App\Repositories\ReportRepository;
use App\Services\ReportService;

require_once dirname(__DIR__) . '/bootstrap.php';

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
 * Assert that a result contains the expected error code.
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
            'Expected error code %s; received %s.',
            $expectedCode,
            $result->errorCode() ?? 'null'
        )
    );
}

/**
 * Create the report service using the real PostgreSQL repository.
 *
 * @return ReportService
 */
function createReportService(): ReportService
{
    return new ReportService(new ReportRepository());
}

/**
 * Assert the standard report response structure.
 *
 * @param Result $result
 */
function assertValidReportResponse(Result $result): void
{
    assertTrue(
        $result->isSuccess(),
        sprintf(
            'Report generation failed: %s [%s].',
            $result->message(),
            $result->errorCode() ?? 'no error code'
        )
    );

    $data = $result->data();

    assertTrue(is_array($data), 'Report data must be an array.');
    assertTrue(
        isset($data['summary']) && is_array($data['summary']),
        'Report summary must be an array.'
    );
    assertTrue(
        isset($data['items']) && is_array($data['items']),
        'Report items must be an array.'
    );
    assertTrue(
        isset($data['pagination']) && is_array($data['pagination']),
        'Report pagination must be an array.'
    );

    $pagination = $data['pagination'];

    foreach (
        ['page', 'limit', 'total', 'total_pages'] as $key
    ) {
        assertTrue(
            isset($pagination[$key]) && is_int($pagination[$key]),
            sprintf('Pagination field "%s" must be an integer.', $key)
        );
    }

    foreach (
        ['has_previous_page', 'has_next_page'] as $key
    ) {
        assertTrue(
            isset($pagination[$key]) && is_bool($pagination[$key]),
            sprintf('Pagination field "%s" must be a boolean.', $key)
        );
    }

    assertTrue($pagination['page'] >= 1, 'Page must be at least 1.');
    assertTrue($pagination['limit'] >= 1, 'Limit must be positive.');
    assertTrue($pagination['total'] >= 0, 'Total cannot be negative.');
    assertTrue(
        $pagination['total_pages'] >= 0,
        'Total pages cannot be negative.'
    );
    assertTrue(
        count($data['items']) <= $pagination['limit'],
        'Returned items exceed the pagination limit.'
    );
}

/*
 * Input validation tests do not need a database connection.
 */
$unconstructedRepository = (new ReflectionClass(ReportRepository::class))
    ->newInstanceWithoutConstructor();

$validationService = new ReportService($unconstructedRepository);

runTest(
    'Missing report type is rejected',
    static function () use ($validationService): void {
        assertFailureCode(
            $validationService->execute(),
            'INVALID_REPORT_TYPE'
        );
    }
);

runTest(
    'Non-string report type is rejected',
    static function () use ($validationService): void {
        assertFailureCode(
            $validationService->execute(['type' => 123]),
            'INVALID_REPORT_TYPE'
        );
    }
);

runTest(
    'Unknown report type is rejected',
    static function () use ($validationService): void {
        assertFailureCode(
            $validationService->execute(['type' => 'unknown']),
            'INVALID_REPORT_TYPE'
        );
    }
);

runTest(
    'Non-array filters are rejected',
    static function () use ($validationService): void {
        assertFailureCode(
            $validationService->execute([
                'type' => 'bookings',
                'filters' => 'invalid',
            ]),
            'INVALID_REPORT_FILTERS'
        );
    }
);

/*
 * Integration tests use the configured PostgreSQL database and real
 * repository queries. The database schema must already be installed.
 */
$reportTypes = [
    'bookings' => 'Booking report',
    'resource_utilization' => 'Resource utilization report',
    'approvals' => 'Approval report',
    'peak_hours' => 'Peak-hour report',
];

foreach ($reportTypes as $type => $label) {
    runTest(
        "{$label} generates a valid response",
        static function () use ($type): void {
            $service = createReportService();

            $result = $service->execute([
                'type' => $type,
                'filters' => [
                    'page' => 1,
                    'limit' => 5,
                ],
            ]);

            assertValidReportResponse($result);

            $pagination = $result->data()['pagination'];

            assertTrue(
                $pagination['page'] === 1,
                'Expected the first page.'
            );

            assertTrue(
                $pagination['limit'] === 5,
                'Expected the requested page size of 5.'
            );
        }
    );
}

echo PHP_EOL;
echo sprintf("Result: %d passed, %d failed.", $passed, $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);