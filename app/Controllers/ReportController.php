<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Policies\AuthorizationContext;
use App\Policies\ReportPolicy;
use App\Services\ExportService;
use App\Services\ReportService;
use App\Support\ExportArtifact;
use App\Support\ReportExportRequest;
use InvalidArgumentException;
use Throwable;

final class ReportController extends Controller
{
    private const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'user_activity',
        'approvals',
        'peak_hours',
    ];

    public function __construct(
        Request $request,
        private readonly ReportService $service,
        private readonly ReportPolicy $reportPolicy,
        private readonly mixed $userIdResolver = null,
        private readonly ?ExportService $exportService = null
    ) {
        parent::__construct($request);
    }

    /**
     * Return a paginated report.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $query = $request->query();
        $query = is_array($query) ? $query : [];

        $type = $query['type'] ?? null;

        if (
            !is_string($type)
            || !in_array($type, self::REPORT_TYPES, true)
        ) {
            return Response::error(
                'INVALID_REPORT_TYPE',
                'A valid report type is required.',
                [],
                422
            );
        }

        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return Response::error(
                'UNAUTHENTICATED',
                'Authentication is required.',
                [],
                401
            );
        }

        try {
            $authorized = $this->reportPolicy->can(
                new AuthorizationContext(
                    $userId,
                    'view',
                    'report',
                    null,
                    null,
                    ['report_type' => $type]
                )
            );
        } catch (Throwable $exception) {
            error_log(
                'Report authorization failed: ' . $exception->getMessage()
            );

            return Response::error(
                'AUTHORIZATION_FAILED',
                'Report authorization could not be completed.',
                [],
                500
            );
        }

        if (!$authorized) {
            return Response::error(
                'FORBIDDEN',
                'You are not allowed to view this report.',
                [],
                403
            );
        }

        unset($query['type'], $query['_']);

        return Response::fromResult(
            $this->service->execute([
                'type' => $type,
                'filters' => $query,
            ])
        );
    }

    /**
     * Export a report as an Excel workbook.
     *
     * @param Request $request Current HTTP request.
     * @return Response File download or API error.
     */
    public function exportExcel(Request $request): Response
    {
        return $this->exportAs($request, 'xlsx');
    }

    /**
     * Export a report as a PDF document.
     *
     * @param Request $request Current HTTP request.
     * @return Response File download or API error.
     */
    public function exportPdf(Request $request): Response
    {
        return $this->exportAs($request, 'pdf');
    }

    /**
     * Authorize and generate a report export.
     *
     * @param Request $request Current HTTP request.
     * @param string $format Required export format.
     * @return Response File download or API error.
     */
    private function exportAs(
        Request $request,
        string $format
    ): Response {
        if ($this->exportService === null) {
            return Response::error(
                'EXPORT_UNAVAILABLE',
                'Report export is not configured.',
                [],
                500
            );
        }

        $query = $request->query();
        $query = is_array($query) ? $query : [];

        try {
            $query['format'] = $format;
            $exportRequest = ReportExportRequest::fromQuery($query);
        } catch (InvalidArgumentException $exception) {
            return Response::error(
                'INVALID_REPORT_INPUT',
                $exception->getMessage(),
                [],
                422
            );
        } catch (Throwable $exception) {
            error_log(
                'Export request validation failed: '
                . $exception->getMessage()
            );

            return Response::error(
                'INVALID_REPORT_INPUT',
                'The export request is invalid.',
                [],
                422
            );
        }

        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return Response::error(
                'UNAUTHENTICATED',
                'Authentication is required.',
                [],
                401
            );
        }

        try {
            $authorized = $this->reportPolicy->can(
                new AuthorizationContext(
                    $userId,
                    'export',
                    'report',
                    null,
                    null,
                    ['report_type' => $exportRequest->type()]
                )
            );
        } catch (Throwable $exception) {
            error_log(
                'Report export authorization failed: '
                . $exception->getMessage()
            );

            return Response::error(
                'AUTHORIZATION_FAILED',
                'Report export authorization could not be completed.',
                [],
                500
            );
        }

        if (!$authorized) {
            return Response::error(
                'FORBIDDEN',
                'You are not allowed to export this report.',
                [],
                403
            );
        }

        unset($query['type'], $query['format'], $query['_']);

        $result = $this->exportService->export(
            $exportRequest,
            $query
        );

        if (!$result->isSuccess()) {
            return Response::fromResult($result);
        }

        $artifact = $result->data();

        if (!$artifact instanceof ExportArtifact) {
            return Response::error(
                'EXPORT_GENERATION_FAILED',
                'The report export could not be generated.',
                [],
                500
            );
        }

        return Response::download($artifact);
    }

    /**
     * Resolve the current authenticated user ID.
     *
     * @return int|null Authenticated user ID.
     */
    private function authenticatedUserId(): ?int
    {
        if (is_callable($this->userIdResolver)) {
            $userId = ($this->userIdResolver)($this->request);

            if (is_int($userId) && $userId > 0) {
                return $userId;
            }

            if (
                is_string($userId)
                && ctype_digit($userId)
                && (int) $userId > 0
            ) {
                return (int) $userId;
            }

            return null;
        }

        $userId = Session::get('auth.user_id');

        if (is_int($userId) && $userId > 0) {
            return $userId;
        }

        if (
            is_string($userId)
            && ctype_digit($userId)
            && (int) $userId > 0
        ) {
            return (int) $userId;
        }

        return null;
    }
}