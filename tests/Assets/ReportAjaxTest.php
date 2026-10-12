<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$scriptPath = $projectRoot . '/public/assets/js/pages/reports/reports.js';
$controllerPath = $projectRoot . '/app/Controllers/ViewController.php';

function assertReportAjax(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }

    echo "PASS: {$message}" . PHP_EOL;
}

assertReportAjax(
    is_file($scriptPath),
    'Report AJAX script exists'
);

$script = file_get_contents($scriptPath);

assertReportAjax(
    is_string($script) && $script !== '',
    'Report AJAX script is readable'
);

$requiredFeatures = [
    '$.ajax(' => 'Uses jQuery AJAX',
    "method: 'GET'" => 'Uses GET requests',
    'url: apiUrl' => 'Calls the reports API URL',
    'start_date' => 'Supports start-date filtering',
    'end_date' => 'Supports end-date filtering',
    'requestData.status' => 'Supports status filtering',
    'renderSummary(' => 'Renders report summary metrics',
    'renderRows(' => 'Renders report table rows',
    'renderPagination(' => 'Renders pagination',
    'setLoading(' => 'Handles loading state',
    'showError(' => 'Handles errors',
    'data-reports-empty' => 'Handles empty results',
    'state.request.abort()' => 'Cancels an outstanding request',
    '.text(' => 'Uses text rendering to avoid HTML injection',
    'summary.by_status' => 'Supports nested booking-status summary metrics',
    'approved' => 'Supports approved summary metrics',
    'pending' => 'Supports pending summary metrics',
    'rejected' => 'Supports rejected summary metrics',
    'has_previous_page' => 'Supports API previous-page metadata',
    'has_next_page' => 'Supports API next-page metadata',
    'requestId !== state.requestId' => 'Ignores stale AJAX responses'
];

foreach ($requiredFeatures as $needle => $description) {
    assertReportAjax(
        str_contains($script, $needle),
        $description
    );
}

assertReportAjax(
    is_file($controllerPath),
    'View controller exists'
);

$controller = file_get_contents($controllerPath);

assertReportAjax(
    is_string($controller)
        && str_contains($controller, 'assets/js/pages/reports/reports.js'),
    'Reports page loads the AJAX script'
);

echo 'All Report AJAX tests passed.' . PHP_EOL;
