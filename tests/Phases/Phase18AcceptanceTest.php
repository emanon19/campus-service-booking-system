<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;

/**
 * Read a required project file.
 *
 * @param string $relativePath Project-relative file path.
 * @return string File contents.
 */
$source = static function (string $relativePath) use ($root): string {
    $path = $root . DIRECTORY_SEPARATOR . $relativePath;

    if (!is_file($path)) {
        throw new RuntimeException(
            sprintf('Required file is missing: %s', $relativePath)
        );
    }

    $contents = file_get_contents($path);

    if ($contents === false) {
        throw new RuntimeException(
            sprintf('Unable to read file: %s', $relativePath)
        );
    }

    return $contents;
};

/**
 * Run one acceptance assertion and report its result.
 *
 * @param string $name Test name.
 * @param callable(): void $assertion Assertion callback.
 */
$test = static function (
    string $name,
    callable $assertion
) use (&$passed, &$failed): void {
    try {
        $assertion();
        ++$passed;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        ++$failed;
        echo "[FAIL] {$name}: {$exception->getMessage()}" . PHP_EOL;
    }
};

/**
 * Assert that source contains a required contract.
 *
 * @param string $contents Source contents.
 * @param string $expected Required source fragment.
 * @param string $message Failure message.
 */
$contains = static function (
    string $contents,
    string $expected,
    string $message
): void {
    if (!str_contains($contents, $expected)) {
        throw new RuntimeException($message);
    }
};

/**
 * Assert that a required test file exists.
 *
 * @param string $relativePath Project-relative test path.
 */
$testFileExists = static function (string $relativePath) use ($root): void {
    if (!is_file($root . DIRECTORY_SEPARATOR . $relativePath)) {
        throw new RuntimeException(
            sprintf('Required regression test is missing: %s', $relativePath)
        );
    }
};

echo "Phase 18.11 — Phase Acceptance Tests" . PHP_EOL . PHP_EOL;

/*
 * 18.11.1 Booking audit tests.
 */
$test('Booking lifecycle events are registered for auditing', static function () use (
    $source,
    $contains
): void {
    $entryPoint = $source('public/index.php');
    $observer = $source('app/Observers/AuditLogObserver.php');

    foreach ([
        'BookingCreated::class',
        'BookingUpdated::class',
        'BookingCancelled::class',
    ] as $eventClass) {
        $contains(
            $entryPoint,
            $eventClass,
            "Missing audit observer registration for {$eventClass}."
        );

        $observerEventClass = str_replace('::class', '', $eventClass);

        $contains(
            $observer,
            'instanceof ' . $observerEventClass,
            "Audit observer does not handle {$eventClass}."
        );
    }

    foreach ([
        'BookingCreated.php',
        'BookingUpdated.php',
        'BookingCancelled.php',
    ] as $eventFile) {
        $source('app/Events/' . $eventFile);
    }
});

$test('Booking audit events preserve actor attribution', static function () use (
    $source,
    $contains
): void {
    foreach ([
        'BookingCreated.php',
        'BookingUpdated.php',
        'BookingCancelled.php',
    ] as $eventFile) {
        $event = $source('app/Events/' . $eventFile);

        $contains(
            $event,
            'actor_id',
            "{$eventFile} must include actor attribution."
        );
    }

    $observer = $source('app/Observers/AuditLogObserver.php');

    $contains(
        $observer,
        'booking.created',
        'Booking creation audit action is missing.'
    );

    $contains(
        $observer,
        'booking.updated',
        'Booking update audit action is missing.'
    );

    $contains(
        $observer,
        'booking.cancelled',
        'Booking cancellation audit action is missing.'
    );
});

/*
 * 18.11.2 Approval audit tests.
 */
$test('Approval decisions are registered for auditing', static function () use (
    $source,
    $contains
): void {
    $entryPoint = $source('public/index.php');
    $observer = $source('app/Observers/AuditLogObserver.php');

    foreach ([
        'BookingApproved::class',
        'BookingRejected::class',
    ] as $eventClass) {
        $contains(
            $entryPoint,
            $eventClass,
            "Missing audit observer registration for {$eventClass}."
        );

        $observerEventClass = str_replace('::class', '', $eventClass);

        $contains(
            $observer,
            'instanceof ' . $observerEventClass,
            "Audit observer does not handle {$eventClass}."
        );
    }

    $approvalService = $source('app/Services/BookingApprovalService.php');

    $contains(
        $approvalService,
        'new BookingApproved(',
        'Approval service must emit the approval event.'
    );

    $contains(
        $approvalService,
        'new BookingRejected(',
        'Approval service must emit the rejection event.'
    );
});

$test('Approval audit events preserve decision attribution', static function () use (
    $source,
    $contains
): void {
    foreach ([
        'BookingApproved.php',
        'BookingRejected.php',
    ] as $eventFile) {
        $event = $source('app/Events/' . $eventFile);

        $contains(
            $event,
            'decided_by',
            "{$eventFile} must include the decision actor."
        );
    }

    $observer = $source('app/Observers/AuditLogObserver.php');

    $contains(
        $observer,
        'booking.approved',
        'Booking approval audit action is missing.'
    );

    $contains(
        $observer,
        'booking.rejected',
        'Booking rejection audit action is missing.'
    );
});

/*
 * 18.11.3 Resource and administrator audit tests.
 */
$test('Resource lifecycle and deletion events are registered', static function () use (
    $source,
    $contains
): void {
    $entryPoint = $source('public/index.php');
    $observer = $source('app/Observers/AuditLogObserver.php');
    $resourceService = $source('app/Services/ResourceService.php');

    foreach ([
        'ResourceCreated::class',
        'ResourceUpdated::class',
        'ResourceActivated::class',
        'ResourceDeactivated::class',
        'ResourceDeleted::class',
    ] as $eventClass) {
        $contains(
            $entryPoint,
            $eventClass,
            "Missing audit observer registration for {$eventClass}."
        );

        $observerEventClass = str_replace('::class', '', $eventClass);

        $contains(
            $observer,
            'instanceof ' . $observerEventClass,
            "Audit observer does not handle {$eventClass}."
        );
    }

    $contains(
        $resourceService,
        'new ResourceDeleted(',
        'Resource deletion must emit a ResourceDeleted event.'
    );

    $deletedEvent = $source('app/Events/ResourceDeleted.php');

    $contains(
        $deletedEvent,
        'actor_id',
        'ResourceDeleted must preserve the actor ID.'
    );

    $contains(
        $deletedEvent,
        'resource',
        'ResourceDeleted must preserve the deleted resource snapshot.'
    );
});

$test('Audit writes use the critical observer contract', static function () use (
    $source,
    $contains
): void {
    $observer = $source('app/Observers/AuditLogObserver.php');
    $criticalObserver = $source('app/Observers/CriticalObserver.php');
    $dispatcher = $source('app/Events/EventDispatcher.php');

    $contains(
        $observer,
        'CriticalObserver',
        'AuditLogObserver must implement CriticalObserver.'
    );

    $contains(
        $criticalObserver,
        'Observer',
        'CriticalObserver must extend the observer contract.'
    );

    $contains(
        $dispatcher,
        'dispatchCritical',
        'EventDispatcher must provide critical dispatch.'
    );

    $contains(
        $dispatcher,
        '$observer->handle($event)',
        'Critical dispatch must execute the observer.'
    );
});

$test('Audit records remove sensitive fields', static function () use (
    $source,
    $contains
): void {
    $service = $source('app/Services/AuditLogService.php');

    foreach ([
        'password',
        'secret',
        'token',
        'authorization',
        'cookie',
    ] as $sensitiveField) {
        $contains(
            $service,
            $sensitiveField,
            "AuditLogService must filter sensitive field category: {$sensitiveField}."
        );
    }
});

/*
 * 18.11.4 Audit filtering and pagination tests.
 */
$test('Audit API validates pagination and filters', static function () use (
    $source,
    $contains
): void {
    $controller = $source('app/Controllers/AuditLogController.php');

    foreach ([
        "'page'",
        "'per_page'",
        "'action'",
        "'entity_type'",
        "'entity_id'",
        "'user_id'",
        "'from'",
        "'to'",
        'VALIDATION_ERROR',
    ] as $contract) {
        $contains(
            $controller,
            $contract,
            "Audit API validation contract is missing: {$contract}."
        );
    }

    $contains(
        $controller,
        '($page - 1) * $perPage',
        'Audit pagination must calculate the offset from the page.'
    );
});

$test('Audit repository restricts filters and orders pagination stably', static function () use (
    $source,
    $contains
): void {
    $repository = $source('app/Repositories/AuditLogRepository.php');

    foreach ([
        "'user_id'",
        "'action'",
        "'entity_type'",
        "'entity_id'",
        "'created_from'",
        "'created_to'",
        'LIMIT :limit OFFSET :offset',
        'ORDER BY created_at DESC, id DESC',
    ] as $contract) {
        $contains(
            $repository,
            $contract,
            "Audit repository contract is missing: {$contract}."
        );
    }

    $contains(
        $repository,
        'Unsupported audit log filter',
        'Unsupported audit filters must be rejected.'
    );

    $contains(
        $repository,
        'Audit log page size must be between 1 and 100.',
        'Repository must enforce its maximum page size.'
    );
});

$test('Existing audit API integration tests cover filters and pagination', static function () use (
    $source,
    $contains
): void {
    $testSource = $source('tests/API/AuditApiTest.php');

    foreach ([
        'Pagination parameters are accepted',
        'Action filter is accepted',
        'User and entity type filters are accepted',
        'Valid date range is accepted',
        'Page zero is rejected',
        'Page size above 100 is rejected',
        'Invalid date is rejected',
        'Reversed date range is rejected',
    ] as $case) {
        $contains(
            $testSource,
            $case,
            "Audit API integration test is missing case: {$case}."
        );
    }
});

/*
 * 18.11.5 RBAC and IDOR regression tests.
 */
$test('Audit endpoint enforces administrator access', static function () use (
    $source,
    $contains
): void {
    $controller = $source('app/Controllers/AuditLogController.php');

    $contains(
        $controller,
        'RoleNames::ADMIN',
        'Audit endpoint must check the administrator role.'
    );

    $contains(
        $controller,
        'Response::error(',
        'Unauthorized audit access must return an error response.'
    );

    $contains(
        $controller,
        "'FORBIDDEN'",
        'Unauthorized audit access must return FORBIDDEN.'
    );
});

$test('Authorization and privilege-escalation tests remain present', static function () use (
    $testFileExists
): void {
    foreach ([
        'tests/API/AuthorizationMiddlewareTest.php',
        'tests/API/AuthorizationPrivilegeEscalationTest.php',
        'tests/API/AuthorizationSecurityAuditTest.php',
        'tests/Policies/BookingPolicyTest.php',
        'tests/Policies/ResourcePolicyTest.php',
        'tests/Policies/SupervisorPolicyTest.php',
        'tests/Services/BookingApprovalServiceTest.php',
        'tests/Controllers/BookingApprovalControllerTest.php',
    ] as $relativePath) {
        $testFileExists($relativePath);
    }
});

/*
 * 18.11.6 Regression tests for Phases 1–17.
 */
$test('Core security, transaction, and event regressions remain present', static function () use (
    $testFileExists
): void {
    foreach ([
        'tests/Core/CsrfTest.php',
        'tests/Core/SessionSecurityTest.php',
        'tests/Middleware/AuthMiddlewareTest.php',
        'tests/Middleware/CsrfMiddlewareTest.php',
        'tests/Middleware/PermissionMiddlewareTest.php',
        'tests/Middleware/RoleMiddlewareTest.php',
        'tests/Integration/TransactionTest.php',
        'tests/Integration/TransactionAfterCommitTest.php',
        'tests/Integration/BookingConcurrencyTest.php',
        'tests/Integration/BookingApprovalIntegrityTest.php',
        'tests/Events/EventDispatcherTest.php',
        'tests/Events/EventDispatcherTest18.php',
    ] as $relativePath) {
        $testFileExists($relativePath);
    }
});

$test('Booking, resource, availability, and notification regressions remain present', static function () use (
    $testFileExists
): void {
    foreach ([
        'tests/Services/BookingServiceTest.php',
        'tests/Services/BookingServiceTransactionTest.php',
        'tests/Services/BookingTransactionTest.php',
        'tests/Services/ResourceServiceTest.php',
        'tests/Integration/ResourceAuditIntegrationTest.php',
        'tests/Integration/AvailabilityIntegrationTest.php',
        'tests/Integration/AvailabilityConcurrencyTest.php',
        'tests/Integration/NotificationRegressionTest.php',
        'tests/Controllers/NotificationControllerTest.php',
        'tests/Repositories/BookingRepositoryTest.php',
        'tests/Repositories/ResourceRepositoryTest.php',
    ] as $relativePath) {
        $testFileExists($relativePath);
    }
});

echo PHP_EOL;
echo sprintf(
    "Phase 18.11 results: %d passed, %d failed.%s",
    $passed,
    $failed,
    PHP_EOL
);

exit($failed === 0 ? 0 : 1);