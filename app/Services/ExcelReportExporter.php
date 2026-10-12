<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

final class ExcelReportExporter implements ReportExporterInterface
{
    private const FORMAT = 'xlsx';

    private const CONTENT_TYPE =
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function format(): string
    {
        return self::FORMAT;
    }

    public function contentType(): string
    {
        return self::CONTENT_TYPE;
    }

    /**
     * Export report summary and items to an Excel workbook.
     *
     * @param array<string, mixed> $report
     * @param string $destinationPath
     */
    public function export(array $report, string $destinationPath): void
    {
        if (trim($destinationPath) === '') {
            throw new InvalidArgumentException(
                'Export destination path cannot be empty.'
            );
        }

        $directory = dirname($destinationPath);

        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException(
                'Export destination directory does not exist or is not writable.'
            );
        }

        $items = $report['items'] ?? [];

        if (!is_array($items)) {
            throw new InvalidArgumentException(
                'Report items must be an array.'
            );
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException(
                    'Each report item must be an array.'
                );
            }
        }

        $spreadsheet = new Spreadsheet();

        try {
            $summarySheet = $spreadsheet->getActiveSheet();
            $summarySheet->setTitle('Summary');

            $summarySheet->setCellValue('A1', 'Campus Booking Report');
            $summarySheet->setCellValue('A2', 'Generated At');
            $summarySheet->setCellValue('B2', date(DATE_ATOM));

            $row = 4;
            $summarySheet->setCellValue('A' . $row, 'Summary');
            $row++;

            $summary = $report['summary'] ?? [];

            if (!is_array($summary)) {
                throw new InvalidArgumentException(
                    'Report summary must be an array.'
                );
            }

            foreach ($summary as $key => $value) {
                $summarySheet->setCellValueExplicit(
                    'A' . $row,
                    (string) $key,
                    DataType::TYPE_STRING
                );

                $this->writeValue(
                    $summarySheet,
                    'B' . $row,
                    $value
                );

                $row++;
            }

            $pagination = $report['pagination'] ?? [];

            if (!is_array($pagination)) {
                throw new InvalidArgumentException(
                    'Report pagination must be an array.'
                );
            }

            if ($pagination !== []) {
                $row++;
                $summarySheet->setCellValue('A' . $row, 'Pagination');
                $row++;

                foreach ($pagination as $key => $value) {
                    $summarySheet->setCellValueExplicit(
                        'A' . $row,
                        (string) $key,
                        DataType::TYPE_STRING
                    );

                    $this->writeValue(
                        $summarySheet,
                        'B' . $row,
                        $value
                    );

                    $row++;
                }
            }

            $summarySheet->getStyle('A1:B1')->getFont()->setBold(true);
            $summarySheet->getStyle('A1:B1')->getFont()->setSize(14);
            $summarySheet->getStyle(
                'A1:B' . max(1, $row)
            )->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $summarySheet->getColumnDimension('A')->setAutoSize(true);
            $summarySheet->getColumnDimension('B')->setAutoSize(true);

            $dataSheet = $spreadsheet->createSheet();
            $dataSheet->setTitle('Data');

            $headers = [];

            foreach ($items as $item) {
                foreach (array_keys($item) as $key) {
                    $header = (string) $key;

                    if (!in_array($header, $headers, true)) {
                        $headers[] = $header;
                    }
                }
            }

            if ($headers === []) {
                $dataSheet->setCellValue('A1', 'No data');
            } else {
                foreach ($headers as $index => $header) {
                    $column = $index + 1;

                    $dataSheet->setCellValueExplicit(
                        [$column, 1],
                        $header,
                        DataType::TYPE_STRING
                    );
                }

                $dataSheet->getStyle(
                    'A1:' . $dataSheet->getHighestColumn() . '1'
                )->getFont()->setBold(true);

                $dataSheet->freezePane('A2');

                foreach ($items as $itemIndex => $item) {
                    $rowNumber = $itemIndex + 2;

                    foreach ($headers as $columnIndex => $header) {
                        $column = $columnIndex + 1;

                        $this->writeValue(
                            $dataSheet,
                            [$column, $rowNumber],
                            $item[$header] ?? null
                        );
                    }
                }

                foreach (range(1, count($headers)) as $column) {
                    $dataSheet->getColumnDimensionByColumn($column)
                        ->setAutoSize(true);
                }
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($destinationPath);

            if (!is_file($destinationPath) || filesize($destinationPath) === 0) {
                throw new RuntimeException(
                    'Excel export did not produce a valid output file.'
                );
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Write a value without interpreting user-provided strings as formulas.
     *
     * @param mixed $coordinate
     * @param mixed $value
     */
    private function writeValue(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        mixed $coordinate,
        mixed $value
    ): void {
        if ($value === null) {
            $sheet->setCellValue($coordinate, null);
            return;
        }

        if (is_bool($value) || is_int($value) || is_float($value)) {
            $sheet->setCellValue($coordinate, $value);
            return;
        }

        if (is_array($value) || is_object($value)) {
            $value = json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } else {
            $value = (string) $value;
        }

        $sheet->setCellValueExplicit(
            $coordinate,
            $value,
            DataType::TYPE_STRING
        );
    }
}