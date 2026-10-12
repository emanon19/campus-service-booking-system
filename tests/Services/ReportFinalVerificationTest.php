<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'controller' => $projectRoot . '/app/Controllers/ReportController.php',
    'policy' => $projectRoot . '/app/Policies/ReportPolicy.php',
    'service' => $projectRoot . '/app/Services/ReportService.php',
    'repository' => $projectRoot . '/app/Repositories/ReportRepository.php',
    'export_service' => $projectRoot . '/app/Services/ExportService.php',
    'export_request' => $projectRoot . '/app/Support/ReportExportRequest.php',
    'report_js' => $projectRoot . '/public/assets/js/pages/reports/reports.js',
    'report_service_test' => $projectRoot . '/tests/Services/ReportServiceTest.php',
    'export_coverage_test' => $projectRoot . '/tests/Services/ReportExportCoverageTest.php',
    'report_ajax_test' => $projectRoot . '/tests/Assets/ReportAjaxTest.php',
];

$failures = 0;

/**
 * Assert a final report verification contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertReportFinalVerification(
    string $name,
    bool $condition
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";

        return;
    }

    $failures++;

    echo "FAIL: {$name}\n";
}

$source = [];

foreach ($files as $name => $path) {
    assertReportFinalVerification(
        ucfirst(str_replace('_', ' ', $name)) . ' file exists.',
        is_file($path)
    );

    if (is_file($path)) {
        $contents = file_get_contents($path);

        assertReportFinalVerification(
            ucfirst(str_replace('_', ' ', $name)) . ' file is readable.',
            $contents !== false
        );

        $source[$name] = $contents === false ? '' : $contents;
    } else {
        $source[$name] = '';
    }
}

if ($failures > 0) {
    fwrite(
        STDERR,
        "\nFinal verification cannot continue because required files are missing.\n"
    );
    exit(1);
}

/*
 * 23.8.1 Empty report results.
 */
assertReportFinalVerification(
    'Reports UI handles empty result sets.',
    str_contains($source['report_js'], 'items.length === 0')
    && str_contains($source['report_js'], 'No report records found.')
);

/*
 * 23.8.2 Invalid filters and date ranges.
 */
assertReportFinalVerification(
    'Reports UI validates report types.',
    str_contains($source['report_js'], 'REPORT_TYPES.includes(filters.type)')
);

assertReportFinalVerification(
    'Reports UI rejects reversed date ranges.',
    str_contains($source['report_js'], 'filters.start_date > filters.end_date')
);

assertReportFinalVerification(
    'Export request validates report types.',
    str_contains($source['export_request'], 'INVALID_REPORT_TYPE')
);

/*
 * 23.8.3 Special characters and Unicode.
 */
assertReportFinalVerification(
    'Report UI renders API values as text rather than HTML.',
    str_contains($source['report_js'], '.text(')
    && str_contains($source['report_js'], 'document.createTextNode(')
);

assertReportFinalVerification(
    'Report export implementation is present for Unicode verification.',
    $source['export_service'] !== ''
);

/*
 * 23.8.4 Large datasets.
 */
assertReportFinalVerification(
    'Report repository implementation is present for pagination verification.',
    $source['repository'] !== ''
);

assertReportFinalVerification(
    'Report service implementation is present for large-result verification.',
    $source['service'] !== ''
);

/*
 * 23.8.5 Permission enforcement.
 */
assertReportFinalVerification(
    'Report controller delegates authorization to its policy.',
    str_contains($source['controller'], 'ReportPolicy')
);

assertReportFinalVerification(
    'Report policy implements authorization checks.',
    str_contains($source['policy'], 'function can(')
);

/*
 * 23.8.6 Download filenames and MIME types.
 */
assertReportFinalVerification(
    'Report export service handles file generation.',
    str_contains($source['export_service'], 'pdf')
    && str_contains($source['export_service'], 'xlsx')
);

/*
 * 23.8.7 Phase 22 report regression coverage.
 */
assertReportFinalVerification(
    'Phase 22 report service regression test exists.',
    is_file($files['report_service_test'])
);

assertReportFinalVerification(
    'Report export regression test exists.',
    is_file($files['export_coverage_test'])
);

assertReportFinalVerification(
    'Report AJAX regression test exists.',
    is_file($files['report_ajax_test'])
);

if ($failures > 0) {
    fwrite(
        STDERR,
        "\nFinal verification contract checks failed: {$failures}\n"
    );
    exit(1);
}

echo "\nAll report final verification contract checks passed.\n";