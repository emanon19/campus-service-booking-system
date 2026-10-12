<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

use App\Services\ExcelReportExporter;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function assertExcelExporter(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo "PASS: {$message}\n";
}

function assertExcelExporterThrows(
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

$exporter = new ExcelReportExporter();
$temporaryPath = tempnam(sys_get_temp_dir(), 'campus_excel_test_');

if ($temporaryPath === false) {
    throw new RuntimeException('Unable to create temporary test file.');
}

$destinationPath = $temporaryPath . '.xlsx';

if (!rename($temporaryPath, $destinationPath)) {
    @unlink($temporaryPath);
    throw new RuntimeException('Unable to prepare temporary Excel file.');
}

try {
    assertExcelExporter(
        $exporter->format() === 'xlsx',
        'Exporter reports the xlsx format.'
    );

    assertExcelExporter(
        $exporter->contentType()
            === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Exporter reports the correct Excel MIME type.'
    );

    $report = [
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
                'notes' => '=HYPERLINK("https://example.com","Open")',
            ],
            [
                'booking_id' => 102,
                'status' => 'pending',
                'resource_name' => 'Computer Lab',
                'notes' => null,
            ],
        ],
        'pagination' => [
            'page' => 1,
            'per_page' => 20,
            'total' => 2,
        ],
    ];

    $exporter->export($report, $destinationPath);

    assertExcelExporter(
        is_file($destinationPath) && filesize($destinationPath) > 0,
        'Exporter creates a non-empty Excel file.'
    );

    $spreadsheet = IOFactory::load($destinationPath);

    try {
        assertExcelExporter(
            $spreadsheet->getSheetNames() === ['Summary', 'Data'],
            'Workbook contains Summary and Data worksheets.'
        );

        $summarySheet = $spreadsheet->getSheetByName('Summary');
        $dataSheet = $spreadsheet->getSheetByName('Data');

        assertExcelExporter(
            $summarySheet?->getCell('A1')->getValue() === 'Campus Booking Report',
            'Summary worksheet has the report title.'
        );

        assertExcelExporter(
            $summarySheet?->getCell('B5')->getValue() === 2,
            'Summary worksheet contains summary values.'
        );

        assertExcelExporter(
            $dataSheet?->getCell('A1')->getValue() === 'booking_id'
                && $dataSheet?->getCell('B1')->getValue() === 'status',
            'Data worksheet contains column headers.'
        );

        assertExcelExporter(
            $dataSheet?->getCell('A2')->getValue() === 101
                && $dataSheet?->getCell('B2')->getValue() === 'approved',
            'Data worksheet contains report rows.'
        );

        assertExcelExporter(
            $dataSheet?->getCell('D2')->getValue()
                === '=HYPERLINK("https://example.com","Open")'
                && $dataSheet?->getCell('D2')->getDataType() === DataType::TYPE_STRING,
            'User-provided formula-like text is stored as a string.'
        );

        assertExcelExporter(
            $dataSheet?->getCell('D3')->getValue() === null,
            'Null report values are preserved as empty cells.'
        );
    } finally {
        $spreadsheet->disconnectWorksheets();
    }

    $emptyPath = $destinationPath . '.empty.xlsx';

    try {
        $exporter->export(['summary' => [], 'items' => []], $emptyPath);

        $emptyWorkbook = IOFactory::load($emptyPath);

        try {
            assertExcelExporter(
                $emptyWorkbook->getSheetByName('Data')?->getCell('A1')->getValue()
                    === 'No data',
                'Empty reports produce a valid workbook.'
            );
        } finally {
            $emptyWorkbook->disconnectWorksheets();
        }
    } finally {
        if (is_file($emptyPath)) {
            unlink($emptyPath);
        }
    }

    assertExcelExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export($report, ''),
        'Empty destination paths are rejected.'
    );

    assertExcelExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export(['items' => 'invalid'], $destinationPath),
        'Invalid report items are rejected.'
    );

    assertExcelExporterThrows(
        InvalidArgumentException::class,
        static fn () => $exporter->export(['summary' => 'invalid'], $destinationPath),
        'Invalid report summaries are rejected.'
    );

    echo "\nAll ExcelReportExporter tests passed.\n";
} finally {
    if (is_file($destinationPath)) {
        unlink($destinationPath);
    }
}