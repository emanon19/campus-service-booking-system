<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$viewPath = $root . '/resources/views/reports/index.php';

$passed = 0;
$failed = 0;

/**
 * Assert a report view expectation.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 * @return void
 */
function assertReportView(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "PASS: {$name}" . PHP_EOL;
        return;
    }

    $failed++;
    echo "FAIL: {$name}" . PHP_EOL;
}

assertReportView(
    'Report view file exists',
    is_file($viewPath)
);

if (!is_file($viewPath)) {
    echo "Result: {$passed} passed, {$failed} failed." . PHP_EOL;
    exit(1);
}

$baseUrl = '/ins3064/finalterm/campus-booking/public';
ob_start();

try {
    require $viewPath;
    $html = (string) ob_get_contents();
} finally {
    ob_end_clean();
}

assertReportView(
    'Report page root is rendered',
    str_contains($html, 'data-reports-page')
);

assertReportView(
    'Configured base URL is rendered',
    str_contains($html, 'data-api-url="/ins3064/finalterm/campus-booking/public"')
);

assertReportView(
    'All four report types are available',
    str_contains($html, 'value="bookings"')
        && str_contains($html, 'value="resource_utilization"')
        && str_contains($html, 'value="approvals"')
        && str_contains($html, 'value="peak_hours"')
);

assertReportView(
    'Date and status filters are present',
    str_contains($html, 'data-reports-start-date')
        && str_contains($html, 'data-reports-end-date')
        && str_contains($html, 'data-reports-status')
);

assertReportView(
    'Summary metric placeholders are present',
    str_contains($html, 'data-reports-summary')
        && str_contains($html, 'data-reports-metric="total"')
        && str_contains($html, 'data-reports-metric="approved"')
);

assertReportView(
    'Results table and pagination are present',
    str_contains($html, 'data-reports-table-body')
        && str_contains($html, 'data-reports-pagination')
        && str_contains($html, 'data-reports-page-prev')
        && str_contains($html, 'data-reports-page-next')
);

assertReportView(
    'Loading, empty, and error states are present',
    str_contains($html, 'data-reports-loading')
        && str_contains($html, 'data-reports-empty')
        && str_contains($html, 'data-reports-error')
);

assertReportView(
    'Filter form and refresh controls are present',
    str_contains($html, 'data-reports-filter-form')
        && str_contains($html, 'data-reports-apply')
        && str_contains($html, 'data-reports-refresh')
        && str_contains($html, 'data-reports-reset')
);

assertReportView(
    'Rendered HTML contains no PHP warnings',
    !str_contains($html, 'Warning:')
        && !str_contains($html, 'Notice:')
        && !str_contains($html, 'Fatal error')
);

echo PHP_EOL;
echo "Result: {$passed} passed, {$failed} failed." . PHP_EOL;

exit($failed === 0 ? 0 : 1);