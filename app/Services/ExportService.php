<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Support\ExportArtifact;
use App\Support\ExportStorage;
use App\Support\ReportExportRequest;
use Throwable;

final class ExportService
{
    private const PAGE_SIZE = 100;
    private const MAX_EXPORT_ROWS = 10000;

    public function __construct(
        private readonly ReportService $reportService,
        private readonly ReportExporterFactory $exporterFactory,
        private readonly ExportStorage $exportStorage
    ) {
    }

    /**
     * Generate a complete report export using the requested filters.
     *
     * @param ReportExportRequest $request Validated export request.
     * @param array<string, mixed> $filters Validated report filter input.
     * @return Result Result data contains an ExportArtifact on success.
     */
    public function export(
        ReportExportRequest $request,
        array $filters
    ): Result {
        $temporaryPath = null;

        try {
            $exporter = $this->exporterFactory->get(
                $request->format()
            );

            $report = $this->loadCompleteReport(
                $request->type(),
                $filters
            );

            if (!$report->isSuccess()) {
                return $report;
            }

            $reportData = $report->data();

            if (!is_array($reportData)) {
                return Result::failure(
                    'The report data could not be prepared for export.',
                    'REPORT_GENERATION_FAILED'
                );
            }

            $temporaryPath = $this->exportStorage->createTemporaryPath(
                $request->fileExtension()
            );

            $exporter->export(
                $reportData,
                $temporaryPath
            );

            $artifact = $this->exportStorage->createArtifact(
                $temporaryPath,
                $request->filename(),
                $exporter->contentType()
            );

            $temporaryPath = null;

            return Result::success($artifact);
        } catch (Throwable $exception) {
            error_log(
                'Report export failed: ' . $exception->getMessage()
            );

            return Result::failure(
                'The report export could not be generated.',
                'EXPORT_GENERATION_FAILED'
            );
        } finally {
            if (
                $temporaryPath !== null
                && is_file($temporaryPath)
            ) {
                try {
                    $this->exportStorage->remove($temporaryPath);
                } catch (Throwable $cleanupException) {
                    error_log(
                        'Report export cleanup failed: '
                        . $cleanupException->getMessage()
                    );
                }
            }
        }
    }

    /**
     * Retrieve all report rows without exporting only the current page.
     *
     * @param string $type Report type.
     * @param array<string, mixed> $filters Report filters.
     * @return Result Complete report data or a failure result.
     */
    private function loadCompleteReport(
        string $type,
        array $filters
    ): Result {
        $items = [];
        $summary = [];
        $total = null;
        $page = 1;

        do {
            $pageFilters = $filters;
            $pageFilters['page'] = $page;
            $pageFilters['limit'] = self::PAGE_SIZE;

            $result = $this->reportService->execute([
                'type' => $type,
                'filters' => $pageFilters,
            ]);

            if (!$result->isSuccess()) {
                return Result::failure(
                    $result->message(),
                    $result->errorCode() ?? 'REPORT_GENERATION_FAILED',
                    $result->errors()
                );
            }

            $data = $result->data();

            if (
                !is_array($data)
                || !isset($data['items'], $data['summary'], $data['pagination'])
                || !is_array($data['items'])
                || !is_array($data['summary'])
                || !is_array($data['pagination'])
            ) {
                return Result::failure(
                    'The report service returned an invalid report structure.',
                    'REPORT_GENERATION_FAILED'
                );
            }

            if ($page === 1) {
                $summary = $data['summary'];
                $total = $data['pagination']['total'] ?? null;

                if (
                    !is_int($total)
                    && !(is_string($total) && ctype_digit($total))
                ) {
                    return Result::failure(
                        'The report service returned an invalid row count.',
                        'REPORT_GENERATION_FAILED'
                    );
                }

                $total = (int) $total;

                if ($total > self::MAX_EXPORT_ROWS) {
                    return Result::failure(
                        sprintf(
                            'This export exceeds the maximum of %d rows. Narrow the report filters and try again.',
                            self::MAX_EXPORT_ROWS
                        ),
                        'EXPORT_LIMIT_EXCEEDED'
                    );
                }
            }

            foreach ($data['items'] as $item) {
                if (!is_array($item)) {
                    return Result::failure(
                        'The report service returned an invalid row.',
                        'REPORT_GENERATION_FAILED'
                    );
                }

                $items[] = $item;
            }

            if (count($items) > self::MAX_EXPORT_ROWS) {
                return Result::failure(
                    sprintf(
                        'This export exceeds the maximum of %d rows.',
                        self::MAX_EXPORT_ROWS
                    ),
                    'EXPORT_LIMIT_EXCEEDED'
                );
            }

            if (count($items) >= $total) {
                break;
            }

            if ($data['items'] === []) {
                return Result::failure(
                    'The report could not be fully retrieved.',
                    'REPORT_GENERATION_FAILED'
                );
            }

            $page++;
        } while (true);

        return Result::success([
            'title' => $this->reportTitle($type),
            'type' => $type,
            'generated_at' => date(DATE_ATOM),
            'summary' => $summary,
            'items' => $items,
            'pagination' => [
                'page' => 1,
                'limit' => count($items),
                'total' => $total,
                'total_pages' => $total === 0 ? 0 : 1,
                'has_previous_page' => false,
                'has_next_page' => false,
            ],
        ]);
    }

    /**
     * Resolve a display title for a supported report type.
     *
     * @param string $type Report type.
     * @return string Report title.
     */
    private function reportTitle(string $type): string
    {
        return match ($type) {
            'bookings' => 'Bookings Report',
            'resource_utilization' => 'Resource Utilization Report',
            'user_activity' => 'User Activity Report',
            'approvals' => 'Approvals Report',
            'peak_hours' => 'Peak Hours Report',
            default => 'Campus Booking Report',
        };
    }
}