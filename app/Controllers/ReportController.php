<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Policies\AuthorizationContext;
use App\Policies\ReportPolicy;
use App\Services\ReportService;
use Throwable;

final class ReportController extends Controller
{
    private const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'approvals',
        'peak_hours',
    ];

    /**
     * @param Request $request Current HTTP request.
     * @param ReportService $service Report application service.
     * @param ReportPolicy $reportPolicy Report authorization policy.
     * @param callable|null $userIdResolver Optional authenticated-user resolver for tests.
     */
    public function __construct(
        Request $request,
        private readonly ReportService $service,
        private readonly ReportPolicy $reportPolicy,
        private readonly mixed $userIdResolver = null
    ) {
        parent::__construct($request);
    }

    /**
     * Generate a report using query-string filters.
     *
     * GET /api/reports?type=bookings&start_date=YYYY-MM-DD&end_date=YYYY-MM-DD
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $type = $request->query('type');

        if (!is_string($type) || !in_array($type, self::REPORT_TYPES, true)) {
            return Response::error(
                'INVALID_REPORT_TYPE',
                'A valid report type is required.',
                ['allowed_types' => self::REPORT_TYPES],
                422
            );
        }

        $userId = $this->authenticatedUserId();

        if ($userId <= 0) {
            return Response::error(
                'AUTHENTICATION_REQUIRED',
                'Authentication is required.',
                [],
                401
            );
        }

        try {
            $authorized = $this->reportPolicy->can(
                new AuthorizationContext(
                    userId: $userId,
                    action: 'view',
                    resourceType: 'report',
                    attributes: ['report_type' => $type]
                )
            );
        } catch (Throwable) {
            return Response::error(
                'INTERNAL_SERVER_ERROR',
                'The report request could not be authorized.',
                [],
                500
            );
        }

        if (!$authorized) {
            return Response::error(
                'FORBIDDEN',
                'You do not have permission to view reports.',
                [],
                403
            );
        }

        $filters = $request->query();
        unset(
            $filters['type'],
            $filters['_']
        );

        return Response::fromResult(
            $this->service->execute([
                'type' => $type,
                'filters' => $filters,
            ])
        );
    }

    /**
     * Resolve the authenticated user ID.
     *
     * @return int Authenticated user ID, or zero when invalid.
     */
    private function authenticatedUserId(): int
    {
        if (is_callable($this->userIdResolver)) {
            $userId = ($this->userIdResolver)();

            return is_int($userId) && $userId > 0
                ? $userId
                : 0;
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

        return 0;
    }
}