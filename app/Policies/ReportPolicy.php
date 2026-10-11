<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Services\AuthorizationService;

final class ReportPolicy extends AbstractPolicy
{
    private const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'approvals',
        'peak_hours',
    ];

    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the user may view or export a report.
     *
     * Expected attributes:
     * - report_type: One of the supported report types.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether the operation is authorized.
     */
    public function can(AuthorizationContext $context): bool
    {
        $reportType = $context->attribute('report_type');

        if (
            !is_string($reportType)
            || !in_array($reportType, self::REPORT_TYPES, true)
        ) {
            return false;
        }

        $permission = match ($context->action()) {
            'view' => PermissionNames::REPORTS_VIEW,
            'export' => PermissionNames::REPORTS_EXPORT,
            default => null,
        };

        if ($permission === null) {
            return false;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            $permission
        );
    }
}