<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Support\ReportExportRequest;
use InvalidArgumentException;

$passed = 0;
$failed = 0;

/**
 * Run a named test.
 *
 * @param string $name Test name.
 * @param callable(): void $callback Test callback.
 */
function testReportExportRequest(
    string $name,
    callable $callback
): void {
    global $passed, $failed;

    try {
        $callback();
        $passed++;

        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;

        fwrite(
            STDERR,
            "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL
        );
    }
}

/**
 * Assert a condition.
 *
 * @param bool $condition Condition to verify.
 * @param string $message Failure message.
 */
function assertReportExportRequest(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Assert that a callback throws the expected exception.
 *
 * @param callable(): mixed $callback Callback to execute.
 * @param class-string<Throwable> $expected Exception class.
 */
function assertReportExportRequestThrows(
    callable $callback,
    string $expected
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $expected) {
            return;
        }

        throw new RuntimeException(
            sprintf(
                'Expected %s, received %s.',
                $expected,
                $exception::class
            )
        );
    }

    throw new RuntimeException(
        sprintf('Expected %s to be thrown.', $expected)
    );
}

testReportExportRequest(
    'Accepts a valid XLSX export request',
    function (): void {
        $request = ReportExportRequest::fromQuery([
            'type' => 'bookings',
            'format' => 'xlsx',
            'page' => '2',
            'limit' => '25',
        ]);

        assertReportExportRequest(
            $request->type() === 'bookings',
            'The report type was not preserved.'
        );

        assertReportExportRequest(
            $request->format() === 'xlsx',
            'The export format was not preserved.'
        );

        assertReportExportRequest(
            $request->contentType()
                === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'The XLSX content type is incorrect.'
        );

        assertReportExportRequest(
            str_ends_with($request->filename(), '.xlsx'),
            'The XLSX filename extension is incorrect.'
        );
    }
);

testReportExportRequest(
    'Accepts a valid PDF export request',
    function (): void {
        $request = ReportExportRequest::fromQuery([
            'type' => 'approvals',
            'format' => 'pdf',
        ]);

        assertReportExportRequest(
            $request->contentType() === 'application/pdf',
            'The PDF content type is incorrect.'
        );

        assertReportExportRequest(
            str_ends_with($request->filename(), '.pdf'),
            'The PDF filename extension is incorrect.'
        );
    }
);

testReportExportRequest(
    'Normalizes the export format to lowercase',
    function (): void {
        $request = ReportExportRequest::fromQuery([
            'type' => 'bookings',
            'format' => 'XLSX',
        ]);

        assertReportExportRequest(
            $request->format() === 'xlsx',
            'The export format was not normalized.'
        );
    }
);

testReportExportRequest(
    'Ignores the cache-busting query parameter',
    function (): void {
        $request = ReportExportRequest::fromQuery([
            'type' => 'bookings',
            'format' => 'pdf',
            '_' => '123456',
        ]);

        assertReportExportRequest(
            $request->type() === 'bookings',
            'The cache-busting parameter affected the report type.'
        );
    }
);

testReportExportRequest(
    'Rejects a missing report type',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'format' => 'xlsx',
            ]),
            InvalidArgumentException::class
        );
    }
);

testReportExportRequest(
    'Rejects a non-string report type',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'type' => ['bookings'],
                'format' => 'xlsx',
            ]),
            InvalidArgumentException::class
        );
    }
);

testReportExportRequest(
    'Rejects an unsupported report type',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'type' => 'users',
                'format' => 'xlsx',
            ]),
            InvalidArgumentException::class
        );
    }
);

testReportExportRequest(
    'Rejects an unsupported export format',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'type' => 'bookings',
                'format' => 'csv',
            ]),
            InvalidArgumentException::class
        );
    }
);

testReportExportRequest(
    'Rejects array-valued export formats',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'type' => 'bookings',
                'format' => ['xlsx'],
            ]),
            InvalidArgumentException::class
        );
    }
);

testReportExportRequest(
    'Rejects invalid report filters',
    function (): void {
        assertReportExportRequestThrows(
            fn () => ReportExportRequest::fromQuery([
                'type' => 'bookings',
                'format' => 'xlsx',
                'unknown_filter' => 'value',
            ]),
            \App\Exceptions\ValidationException::class
        );
    }
);

echo PHP_EOL;
echo sprintf(
    "Results: %d passed, %d failed." . PHP_EOL,
    $passed,
    $failed
);

exit($failed === 0 ? 0 : 1);