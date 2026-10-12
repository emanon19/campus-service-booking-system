<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use InvalidArgumentException;
use RuntimeException;
use JsonException;

final class PdfReportExporter implements ReportExporterInterface
{
    private const FORMAT = 'pdf';

    private const CONTENT_TYPE = 'application/pdf';

    public function format(): string
    {
        return self::FORMAT;
    }

    public function contentType(): string
    {
        return self::CONTENT_TYPE;
    }

    /**
     * Export report data to a paginated PDF document.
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

        $summary = $report['summary'] ?? [];
        $items = $report['items'] ?? [];
        $pagination = $report['pagination'] ?? [];

        if (!is_array($summary)) {
            throw new InvalidArgumentException(
                'Report summary must be an array.'
            );
        }

        if (!is_array($items)) {
            throw new InvalidArgumentException(
                'Report items must be an array.'
            );
        }

        if (!is_array($pagination)) {
            throw new InvalidArgumentException(
                'Report pagination must be an array.'
            );
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException(
                    'Each report item must be an array.'
                );
            }
        }

        $html = $this->buildHtml($report, $summary, $items, $pagination);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        $pdf = $dompdf->output();

        if (!str_starts_with($pdf, '%PDF-')) {
            throw new RuntimeException(
                'PDF export did not produce a valid PDF document.'
            );
        }

        $bytesWritten = file_put_contents(
            $destinationPath,
            $pdf,
            LOCK_EX
        );

        if (
            $bytesWritten === false
            || $bytesWritten !== strlen($pdf)
            || !is_file($destinationPath)
            || filesize($destinationPath) === 0
        ) {
            throw new RuntimeException(
                'Unable to write the PDF export to the destination.'
            );
        }
    }

    /**
     * Build an HTML document suitable for PDF rendering.
     *
     * @param array<string, mixed> $report
     * @param array<string, mixed> $summary
     * @param array<int|string, array<string, mixed>> $items
     * @param array<string, mixed> $pagination
     */
    private function buildHtml(
        array $report,
        array $summary,
        array $items,
        array $pagination
    ): string {
        $title = $this->escape(
            $this->stringify($report['title'] ?? 'Campus Booking Report')
        );

        $reportType = $this->escape(
            $this->stringify($report['type'] ?? 'General Report')
        );

        $generatedAt = $this->escape(date(DATE_ATOM));

        $html = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>' . $title . '</title>
<style>
    @page {
        margin: 24mm 12mm 18mm 12mm;
    }

    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 9px;
        color: #263238;
        line-height: 1.45;
    }

    h1 {
        font-size: 20px;
        margin: 0 0 8px;
        color: #243447;
    }

    h2 {
        font-size: 13px;
        margin: 18px 0 8px;
        color: #243447;
    }

    .metadata {
        margin-bottom: 16px;
        color: #52616b;
        font-size: 9px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        table-layout: auto;
        margin-bottom: 14px;
    }

    thead {
        display: table-header-group;
    }

    tfoot {
        display: table-row-group;
    }

    tr {
        page-break-inside: avoid;
    }

    th, td {
        border: 1px solid #d6dde3;
        padding: 5px;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
    }

    th {
        background-color: #f2f5f7;
        font-weight: bold;
    }

    .summary-table {
        width: 70%;
    }

    .empty {
        color: #667781;
        font-style: italic;
    }
</style>
</head>
<body>
<h1>' . $title . '</h1>
<div class="metadata">
    <strong>Report type:</strong> ' . $reportType . '<br>
    <strong>Generated at:</strong> ' . $generatedAt . '
</div>';

        if ($summary !== []) {
            $html .= '<h2>Summary</h2><table class="summary-table"><thead>
<tr><th>Metric</th><th>Value</th></tr>
</thead><tbody>';

            foreach ($summary as $key => $value) {
                $html .= '<tr><td>'
                    . $this->escape((string) $key)
                    . '</td><td>'
                    . $this->escape($this->stringify($value))
                    . '</td></tr>';
            }

            $html .= '</tbody></table>';
        }

        if ($pagination !== []) {
            $html .= '<h2>Pagination</h2><table class="summary-table">
<thead><tr><th>Property</th><th>Value</th></tr></thead><tbody>';

            foreach ($pagination as $key => $value) {
                $html .= '<tr><td>'
                    . $this->escape((string) $key)
                    . '</td><td>'
                    . $this->escape($this->stringify($value))
                    . '</td></tr>';
            }

            $html .= '</tbody></table>';
        }

        $headers = [];

        foreach ($items as $item) {
            foreach (array_keys($item) as $key) {
                $header = (string) $key;

                if (!in_array($header, $headers, true)) {
                    $headers[] = $header;
                }
            }
        }

        $html .= '<h2>Report Data</h2>';

        if ($headers === []) {
            $html .= '<p class="empty">No data available.</p>';
        } else {
            $html .= '<table><thead><tr>';

            foreach ($headers as $header) {
                $html .= '<th>' . $this->escape($header) . '</th>';
            }

            $html .= '</tr></thead><tbody>';

            foreach ($items as $item) {
                $html .= '<tr>';

                foreach ($headers as $header) {
                    $value = $item[$header] ?? null;

                    $html .= '<td>'
                        . $this->escape($this->stringify($value))
                        . '</td>';
                }

                $html .= '</tr>';
            }

            $html .= '</tbody></table>';
        }

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Convert report values to safe displayable text.
     *
     * @param mixed $value
     */
    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value) || is_object($value)) {
            try {
                return json_encode(
                    $value,
                    JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                throw new InvalidArgumentException(
                    'Report values must be JSON-serializable.',
                    0,
                    $exception
                );
            }
        }

        return (string) $value;
    }

    /**
     * Escape text before inserting it into HTML.
     *
     * @param string $value
     */
    private function escape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}