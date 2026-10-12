<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

use App\Support\ReportExportRequest;

$failures = 0;

function assertExportCoverage(bool $condition, string $message): void
{
    global $failures;

    if (!$condition) {
        $failures++;
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        return;
    }

    fwrite(STDOUT, "PASS: {$message}" . PHP_EOL);
}

/**
 * Read a project file for static integration assertions.
 *
 * @param string $relativePath Path relative to the project root.
 * @return string
 */
function readCoverageSource(string $relativePath): string
{
    global $projectRoot;

    $path = $projectRoot . '/' . $relativePath;
    $contents = is_file($path) ? file_get_contents($path) : false;

    if (!is_string($contents)) {
        throw new RuntimeException(
            'Unable to read required test file: ' . $relativePath
        );
    }

    return $contents;
}

$reportTypes = [
    'bookings',
    'resource_utilization',
    'user_activity',
    'approvals',
    'peak_hours',
];

$formats = ['xlsx', 'pdf'];

foreach ($reportTypes as $type) {
    foreach ($formats as $format) {
        try {
            $request = new ReportExportRequest($type, $format);

            assertExportCoverage(
                $request->type() === $type,
                "{$type} report preserves its type for {$format}"
            );

            assertExportCoverage(
                $request->format() === $format,
                "{$type} report accepts {$format} export"
            );

            assertExportCoverage(
                $request->fileExtension() === $format,
                "{$type} report uses the correct {$format} extension"
            );

            assertExportCoverage(
                $request->contentType() === (
                    $format === 'xlsx'
                        ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                        : 'application/pdf'
                ),
                "{$type} report uses the correct {$format} MIME type"
            );
        } catch (Throwable $exception) {
            assertExportCoverage(
                false,
                "{$type} report supports {$format}: {$exception->getMessage()}"
            );
        }
    }
}

$service = readCoverageSource('app/Services/ReportService.php');
$repository = readCoverageSource('app/Repositories/ReportRepository.php');
$queries = readCoverageSource('app/Repositories/UserActivityReportQueries.php');
$exportService = readCoverageSource('app/Services/ExportService.php');
$requestSource = readCoverageSource('app/Support/ReportExportRequest.php');

assertExportCoverage(
    str_contains($service, "'user_activity' => \$this->getUserActivityReport(\$criteria)"),
    'ReportService dispatches user activity reports'
);

assertExportCoverage(
    str_contains($service, 'public function getUserActivityReport('),
    'ReportService builds user activity report responses'
);

assertExportCoverage(
    str_contains($repository, 'use UserActivityReportQueries;'),
    'ReportRepository includes user activity queries'
);

foreach ([
    'getUserActivitySummary',
    'getUserActivityDetails',
    'countUserActivityDetails',
    'getUserActivityCountsByAction',
] as $method) {
    assertExportCoverage(
        str_contains($queries, 'function ' . $method . '('),
        "User activity repository implements {$method}"
    );
}

assertExportCoverage(
    str_contains($queries, 'FROM audit_logs al'),
    'User activity report reads from audit_logs'
);

assertExportCoverage(
    str_contains($queries, 'al.created_at'),
    'User activity report supports date filtering and ordering'
);

assertExportCoverage(
    str_contains($queries, 'al.user_id'),
    'User activity report supports user filtering'
);

assertExportCoverage(
    str_contains($queries, 'LIMIT :uad_limit OFFSET :uad_offset'),
    'User activity report supports pagination'
);

assertExportCoverage(
    str_contains($requestSource, "'user_activity'"),
    'Export request allows user activity reports'
);

assertExportCoverage(
    str_contains($exportService, "'user_activity' => 'User Activity Report'"),
    'Export service assigns a user activity report title'
);

assertExportCoverage(
    str_contains($exportService, 'private const PAGE_SIZE = 100;')
    && str_contains($exportService, 'private const MAX_EXPORT_ROWS = 10000;')
    && str_contains($exportService, 'private function loadCompleteReport('),
    'Exports retrieve all report pages within the row limit'
);

if ($failures > 0) {
    fwrite(
        STDERR,
        PHP_EOL . "{$failures} report export coverage assertion(s) failed." . PHP_EOL
    );
    exit(1);
}

fwrite(STDOUT, PHP_EOL . 'All report export coverage tests passed.' . PHP_EOL);
