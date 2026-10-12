<?php

declare(strict_types=1);

use App\Services\ExcelReportExporter;
use App\Services\PdfReportExporter;
use App\Services\ReportExporterFactory;
use App\Services\ReportExporterInterface;
use InvalidArgumentException;
use RuntimeException;

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

function assertReportExporterFactory(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo "PASS: {$message}\n";
}

function assertReportExporterFactoryThrows(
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

$excelExporter = new ExcelReportExporter();
$pdfExporter = new PdfReportExporter();

$factory = new ReportExporterFactory([
    $excelExporter,
    $pdfExporter,
]);

assertReportExporterFactory(
    $factory->get('xlsx') === $excelExporter,
    'Factory returns the registered Excel exporter.'
);

assertReportExporterFactory(
    $factory->get('pdf') === $pdfExporter,
    'Factory returns the registered PDF exporter.'
);

assertReportExporterFactory(
    $factory->get(' XLSX ') === $excelExporter,
    'Factory normalizes format casing and surrounding whitespace.'
);

assertReportExporterFactory(
    $factory->supports('xlsx')
        && $factory->supports('pdf'),
    'Factory recognizes registered formats.'
);

assertReportExporterFactory(
    !$factory->supports('csv')
        && !$factory->supports(''),
    'Factory rejects unsupported formats in support checks.'
);

assertReportExporterFactory(
    $factory->supportedFormats() === ['xlsx', 'pdf'],
    'Factory returns registered formats in registration order.'
);

assertReportExporterFactoryThrows(
    InvalidArgumentException::class,
    static fn () => $factory->get('csv'),
    'Unsupported formats throw an exception.'
);

assertReportExporterFactoryThrows(
    InvalidArgumentException::class,
    static fn () => $factory->get(''),
    'Empty formats throw an exception.'
);

assertReportExporterFactoryThrows(
    InvalidArgumentException::class,
    static fn () => new ReportExporterFactory([
        $excelExporter,
        $excelExporter,
    ]),
    'Duplicate exporter formats are rejected.'
);

$emptyFactory = new ReportExporterFactory([]);

assertReportExporterFactory(
    $emptyFactory->supportedFormats() === [],
    'Factory supports an empty exporter registry.'
);

assertReportExporterFactoryThrows(
    InvalidArgumentException::class,
    static fn () => $emptyFactory->get('pdf'),
    'Empty registry cannot resolve an exporter.'
);

$customExporter = new class implements ReportExporterInterface {
    public function format(): string
    {
        return '  CSV  ';
    }

    public function contentType(): string
    {
        return 'text/csv';
    }

    /**
     * @param array<string, mixed> $report
     * @param string $destinationPath
     */
    public function export(array $report, string $destinationPath): void
    {
    }
};

$customFactory = new ReportExporterFactory([$customExporter]);

assertReportExporterFactory(
    $customFactory->get('csv') === $customExporter,
    'Factory supports custom exporters and normalizes registered formats.'
);

assertReportExporterFactoryThrows(
    InvalidArgumentException::class,
    static fn () => new ReportExporterFactory([
        new class implements ReportExporterInterface {
            public function format(): string
            {
                return '';
            }

            public function contentType(): string
            {
                return 'application/octet-stream';
            }

            /**
             * @param array<string, mixed> $report
             * @param string $destinationPath
             */
            public function export(
                array $report,
                string $destinationPath
            ): void {
            }
        },
    ]),
    'Empty registered formats are rejected.'
);

echo "\nAll ReportExporterFactory tests passed.\n";