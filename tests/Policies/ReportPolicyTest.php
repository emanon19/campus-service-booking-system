<?php

declare(strict_types=1);

use App\Policies\AuthorizationContext;
use App\Policies\ReportPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

require_once dirname(__DIR__, 2) . '/tests/bootstrap.php';

/**
 * Evaluate a report authorization request.
 *
 * @param int $userId Authenticated user ID.
 * @param string $action Requested action.
 * @param string|null $reportType Report type.
 * @return bool Whether access is authorized.
 */
function evaluateReportPolicy(
    int $userId,
    string $action,
    ?string $reportType = 'bookings'
): bool {
    $authorizationService = new AuthorizationService(
        new RoleRepository(),
        new PermissionRepository()
    );

    $policy = new ReportPolicy($authorizationService);

    $context = new AuthorizationContext(
        userId: $userId,
        action: $action,
        resourceType: 'report',
        attributes: $reportType === null
            ? []
            : ['report_type' => $reportType]
    );

    return $policy->can($context);
}

$tests = [
    'Unknown authorization action is denied' => static fn (): bool =>
        evaluateReportPolicy(1, 'delete') === false,

    'Unsupported report type is denied' => static fn (): bool =>
        evaluateReportPolicy(1, 'view', 'unknown') === false,

    'Missing report type is denied' => static fn (): bool =>
        evaluateReportPolicy(1, 'view', null) === false,

    'Invalid user ID is rejected' => static function (): bool {
        try {
            evaluateReportPolicy(0, 'view');
        } catch (InvalidArgumentException) {
            return true;
        }

        return false;
    },
];

$failures = 0;

foreach ($tests as $name => $test) {
    try {
        if ($test()) {
            echo "PASS: {$name}" . PHP_EOL;
        } else {
            echo "FAIL: {$name}" . PHP_EOL;
            $failures++;
        }
    } catch (Throwable $exception) {
        echo "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL;
        $failures++;
    }
}

if ($failures > 0) {
    exit(1);
}

echo 'PASS: ReportPolicy validation tests passed.' . PHP_EOL;