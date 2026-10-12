<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\ReportRepository;
use App\Support\ReportSearchCriteria;
use InvalidArgumentException;
use Throwable;

final class ReportService implements ServiceInterface
{
    private const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'user_activity',
        'approvals',
        'peak_hours',
    ];

    public function __construct(
        private readonly ReportRepository $reportRepository
    ) {
    }

    /**
     * Execute a report use case.
     *
     * @param array<string, mixed> $input
     */
    public function execute(array $input = []): Result
    {
        $type = $input['type'] ?? null;

        if (!is_string($type) || !in_array($type, self::REPORT_TYPES, true)) {
            return Result::failure(
                'A valid report type is required.',
                'INVALID_REPORT_TYPE'
            );
        }

        $filters = $input['filters'] ?? [];

        if (!is_array($filters)) {
            return Result::failure(
                'Report filters must be an array.',
                'INVALID_REPORT_FILTERS'
            );
        }

        try {
            $criteria = new ReportSearchCriteria($filters);

            $data = match ($type) {
                'bookings' => $this->getBookingReport($criteria),
                'resource_utilization' => $this->getResourceUtilizationReport($criteria),
                'user_activity' => $this->getUserActivityReport($criteria),
                'approvals' => $this->getApprovalReport($criteria),
                'peak_hours' => $this->getPeakHourReport($criteria),
            };

            return Result::success($data);
        } catch (InvalidArgumentException $exception) {
            return Result::failure(
                $exception->getMessage(),
                'INVALID_REPORT_INPUT'
            );
        } catch (Throwable $exception) {
            error_log(sprintf(
                '[ReportService] %s: %s in %s:%d%s%s',
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                PHP_EOL,
                $exception->getTraceAsString()
            ));

            return Result::failure(
                'The report could not be generated.',
                'REPORT_GENERATION_FAILED'
            );
        }
    }

    /**
     * Retrieve booking summary and paginated details.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getBookingReport(ReportSearchCriteria $criteria): array
    {
        return $this->buildReport(
            $this->reportRepository->getBookingSummary($criteria),
            $this->reportRepository->getBookingDetails($criteria),
            $this->reportRepository->countBookingDetails($criteria),
            $criteria
        );
    }

    /**
     * Retrieve resource utilization summary and paginated details.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getResourceUtilizationReport(
        ReportSearchCriteria $criteria
    ): array {
        return $this->buildReport(
            $this->reportRepository->getResourceUtilizationSummary($criteria),
            $this->reportRepository->getResourceUtilizationDetails($criteria),
            $this->reportRepository->countResourceUtilizationDetails($criteria),
            $criteria
        );
    }

    /**
     * Retrieve user activity summary and paginated audit-log details.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getUserActivityReport(
        ReportSearchCriteria $criteria
    ): array {
        return $this->buildReport(
            $this->reportRepository->getUserActivitySummary($criteria),
            $this->reportRepository->getUserActivityDetails($criteria),
            $this->reportRepository->countUserActivityDetails($criteria),
            $criteria
        );
    }

    /**
     * Retrieve approval summary and paginated details.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getApprovalReport(ReportSearchCriteria $criteria): array
    {
        return $this->buildReport(
            $this->reportRepository->getApprovalSummary($criteria),
            $this->reportRepository->getApprovalDetails($criteria),
            $this->reportRepository->countApprovalDetails($criteria),
            $criteria
        );
    }

    /**
     * Retrieve peak-hour summary and paginated details.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getPeakHourReport(ReportSearchCriteria $criteria): array
    {
        return $this->buildReport(
            $this->reportRepository->getPeakHourSummary($criteria),
            $this->reportRepository->getPeakHourDetails($criteria),
            $this->reportRepository->countPeakHourDetails($criteria),
            $criteria
        );
    }

    /**
     * Build a consistent report response with pagination metadata.
     *
     * @param array<string, mixed> $summary
     * @param array<int, array<string, mixed>> $items
     * @param int $total
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    private function buildReport(
        array $summary,
        array $items,
        int $total,
        ReportSearchCriteria $criteria
    ): array {
        $page = $criteria->page();
        $limit = $criteria->limit();
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $limit);

        return [
            'summary' => $summary,
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_previous_page' => $page > 1,
                'has_next_page' => $page < $totalPages,
            ],
        ];
    }
}