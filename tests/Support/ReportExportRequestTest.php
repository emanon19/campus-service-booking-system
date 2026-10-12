<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

use App\Support\ReportExportRequest;
use App\Exceptions\ValidationException;

function assertReportExportRequest(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo "PASS: {$message}\n";
}

function assertReportExportRequestThrows(
    string $expectedClass,
    callable $callback,
    string $message
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $expectedClass) {
            echo "PASS: {$message}\n";
            return;
        }

        throw new RuntimeException(
            "FAIL: {$message}. Expected {$expectedClass}, got "
            . $exception::class . '.',
            0,
            $exception
        );
    }

    throw new RuntimeException(
        "FAIL: {$message}. No exception was thrown."
    );
}

$xlsxRequest = ReportExportRequest::fromQuery([
    'type' => 'bookings',
    'format' => 'xlsx',
    'status' => 'approved',
    'page' => '2',
    '_' => 'ignored',
]);

assertReportExportRequest(
    $xlsxRequest->type() === 'bookings',
    'Request preserves the selected report type.'
);

assertReportExportRequest(
    $xlsxRequest->format() === 'xlsx',
    'Request preserves the selected export format.'
);

assertReportExportRequest(
    $xlsxRequest->fileExtension() === 'xlsx',
    'Excel exports use the xlsx extension.'
);

assertReportExportRequest(
    $xlsxRequest->contentType()
        === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'Excel exports use the correct MIME type.'
);

assertReportExportRequest(
    $xlsxRequest->criteria() instanceof \App\Support\ReportSearchCriteria,
    'Request constructs validated report search criteria.'
);

assertReportExportRequest(
    $xlsxRequest->filename() !== '',
    'Request generates a non-empty download filename.'
);

assertReportExportRequest(
    basename($xlsxRequest->filename()) === $xlsxRequest->filename(),
    'Generated filenames do not contain directory traversal.'
);

$pdfRequest = ReportExportRequest::fromQuery([
    'type' => 'peak_hours',
    'format' => 'pdf',
]);

assertReportExportRequest(
    $pdfRequest->fileExtension() === 'pdf',
    'PDF exports use the pdf extension.'
);

assertReportExportRequest(
    $pdfRequest->contentType() === 'application/pdf',
    'PDF exports use the correct MIME type.'
);

assertReportExportRequestThrows(
    InvalidArgumentException::class,
    static fn () => ReportExportRequest::fromQuery([
        'type' => 'unknown',
        'format' => 'xlsx',
    ]),
    'Unsupported report types are rejected.'
);

assertReportExportRequestThrows(
    InvalidArgumentException::class,
    static fn () => ReportExportRequest::fromQuery([
        'type' => 'bookings',
        'format' => 'csv',
    ]),
    'Unsupported export formats are rejected.'
);

assertReportExportRequestThrows(
    ValidationException::class,
    static fn () => ReportExportRequest::fromQuery([
        'type' => 'bookings',
        'format' => 'xlsx',
        'page' => '-1',
    ]),
    'Invalid report pagination is rejected.'
);

echo "\nAll ReportExportRequest tests passed.\n";