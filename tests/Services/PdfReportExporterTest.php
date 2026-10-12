<?php

declare(strict_types=1);

use App\Services\PdfReportExporter;

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

function assertPdfExporter(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo "PASS: {$message}\n";
}

function assertPdfExporterThrows(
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

$exporter = new PdfReportExporter();
$temporaryPath = tempnam(sys_get_temp_dir(), 'campus_pdf_test_');

if ($temporaryPath === false) {
    throw new RuntimeException('Unable to create temporary test file.');
}

$destinationPath = $temporaryPath . '.pdf';

if (!rename($temporaryPath, $destinationPath)) {
    @unlink($temporaryPath);
    throw new RuntimeException('Unable to prepare temporary PDF file.');
}

try {
    assertPdfExporter(
        $exporter->format() === 'pdf',
        'Exporter reports the pdf format.'
    );

    assertPdfExporter(
        $exporter->contentType() === 'application/pdf',
        'Exporter reports the correct PDF MIME type.'
    );

    $report = [
        'title' => 'Campus Booking Report',
        'type' => 'bookings',
        'summary' => [
            'total_bookings' => 2,
            'approved' => 1,
            'pending' => 1,
        ],
        'items' => [
            [
                'booking_id' => 101,
                'status' => 'approved',
                'resource_name' => 'Study Room A',
                'notes' => '<script>alert("x")</script>',
            ],
            [
                'booking_id' => 102,
                'status' => 'pending',
                'resource_name' => 'Computer Lab',
                'notes' => 'Phòng học — tiếng Việt',
            ],
        ],
        'pagination' => [
            'page' => 1,
            'per_page' => 20,
            'total' => 2,
        ],
    ];

    $exporter->export($report, $destinationPath);

    assertPdfExporter(
        is_file($destinationPath) && filesize($destinationPath) > 0,
        'Exporter creates a non-empty PDF file.'
    );

    $pdfContents = file_get_contents($destinationPath);

    assertPdfExporter(
        is_string($pdfContents)
            && str_starts_with($pdfContents, '%PDF-'),
        'Exported file has a valid PDF signature.'
    );

    assertPdfExporter(
        is_string($pdfContents)
            && str_contains($pdfContents, '/Type /Page'),
        'Exported PDF contains page objects.'
    );

    $emptyPath = $destinationPath . '.empty.pdf';

    try {
        $exporter->export(
            ['summary' => [], 'items' => []],
            $emptyPath
        );

        $emptyContents = file_get_contents($emptyPath);

        assertPdfExporter(
            is_string($emptyContents)
                && str_starts_with($emptyContents, '%PDF-'),
            'Empty reports produce a valid PDF document.'
        );
    } finally {
        if (is_file($emptyPath)) {
            unlink($emptyPath);
        }
    }

    assertPdfExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export($report, ''),
        'Empty destination paths are rejected.'
    );

    assertPdfExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export(
            ['items' => 'invalid'],
            $destinationPath
        ),
        'Invalid report items are rejected.'
    );

    assertPdfExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export(
            ['summary' => 'invalid'],
            $destinationPath
        ),
        'Invalid report summaries are rejected.'
    );

    echo "\nAll PdfReportExporter tests passed.\n";
} finally {
    if (is_file($destinationPath)) {
        unlink($destinationPath);
    }
}