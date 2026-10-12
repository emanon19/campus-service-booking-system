<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$scriptPath = $projectRoot . '/public/assets/js/pages/reports/reports.js';
$viewPath = $projectRoot . '/resources/views/reports/index.php';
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
    'filters.status' => 'Supports status filtering',
    'renderSummary(' => 'Renders report summary metrics',
    'renderRows(' => 'Renders report table rows',
    'renderPagination(' => 'Renders pagination',
    'setLoading(' => 'Handles report loading state',
    'showError(' => 'Handles request and validation errors',
    'data-reports-empty' => 'Handles empty results',
    'state.request.abort()' => 'Cancels an outstanding report request',
    '.text(' => 'Uses text rendering to avoid HTML injection',
    'summary.by_status' => 'Supports nested booking-status summary metrics',
    'approved' => 'Supports approved summary metrics',
    'pending' => 'Supports pending summary metrics',
    'rejected' => 'Supports rejected summary metrics',
    'has_previous_page' => 'Supports API previous-page metadata',
    'has_next_page' => 'Supports API next-page metadata',
    'requestId !== state.requestId' => 'Ignores stale report AJAX responses',
    'data-reports-export-excel' => 'Supports the Excel export action',
    'data-reports-export-pdf' => 'Supports the PDF export action',
    "'/export/excel'" => 'Uses the Excel export endpoint',
    "'/export/pdf'" => 'Uses the PDF export endpoint',
    "responseType: 'blob'" => 'Requests binary download responses',
    'data: filters' => 'Preserves active filters during export',
    'createObjectURL(blob)' => 'Creates a browser download URL',
    'anchor.download = filename' => 'Sets the downloaded filename',
    'Content-Disposition' => 'Reads the server-provided download filename',
    'application/pdf' => 'Recognizes PDF responses',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' =>
        'Recognizes Excel responses',
    'readBlobText(' => 'Reads binary-wrapped API error responses',
    'setExportLoading(' => 'Handles export loading state',
    'showExportSuccess(' => 'Displays successful export status',
    'clearExportSuccess(' => 'Clears previous export success status',
    'state.exportRequest' => 'Prevents duplicate simultaneous exports',
    'URL.revokeObjectURL(objectUrl)' => 'Releases the browser download URL'
];

foreach ($requiredFeatures as $needle => $description) {
    assertReportAjax(
        str_contains($script, $needle),
        $description
    );
}

assertReportAjax(
    is_file($viewPath),
    'Reports view exists'
);

$view = file_get_contents($viewPath);

assertReportAjax(
    is_string($view) && $view !== '',
    'Reports view is readable'
);

$requiredViewFeatures = [
    'data-reports-export-excel' =>
        'Reports view includes the Excel export button',
    'data-reports-export-pdf' =>
        'Reports view includes the PDF export button',
    'data-reports-export-spinner="excel"' =>
        'Reports view includes the Excel loading indicator',
    'data-reports-export-spinner="pdf"' =>
        'Reports view includes the PDF loading indicator',
    'data-reports-export-success' =>
        'Reports view includes export success feedback',
    'data-reports-error' =>
        'Reports view includes error feedback',
    'data-reports-type' =>
        'Reports view exposes the report type filter',
    'data-reports-start-date' =>
        'Reports view exposes the start-date filter',
    'data-reports-end-date' =>
        'Reports view exposes the end-date filter',
    'data-reports-status' =>
        'Reports view exposes the status filter'
];

foreach ($requiredViewFeatures as $needle => $description) {
    assertReportAjax(
        str_contains($view, $needle),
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
        && str_contains(
            $controller,
            'assets/js/pages/reports/reports.js'
        ),
    'Reports page loads the AJAX script'
);

echo 'All Report AJAX tests passed.' . PHP_EOL;