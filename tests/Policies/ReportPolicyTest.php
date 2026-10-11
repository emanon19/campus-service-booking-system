<?php

declare(strict_types=1);

use App\Database\Database;
use App\Policies\AuthorizationContext;
use App\Policies\ReportPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Security\PermissionNames;
use App\Services\AuthorizationService;

require_once dirname(__DIR__) . '/bootstrap.php';

$pdo = Database::getInstance()->getConnection();

$passed = 0;
$failed = 0;

/**
 * Run a test and report its result.
 *
 * @param string $name Test description.
 * @param callable(): void $test Test callback.
 */
function runReportPolicyTest(string $name, callable $test): void
{
    global $passed, $failed;

    try {
        $test();
        $passed++;
        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL;
    }
}

/**
 * Assert a condition.
 *
 * @param bool $condition Condition to evaluate.
 * @param string $message Failure message.
 */
function assertReportPolicyTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Find a seeded user ID by username.
 *
 * @param PDO $pdo Database connection.
 * @param string $username Username.
 * @return int User ID.
 */
function getReportPolicyUserId(PDO $pdo, string $username): int
{
    $statement = $pdo->prepare(
        'SELECT id FROM users WHERE username = :username LIMIT 1'
    );

    $statement->execute(['username' => $username]);

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            sprintf('Required test user "%s" was not found.', $username)
        );
    }

    return (int) $id;
}

/**
 * Find a seeded role ID by name.
 *
 * @param PDO $pdo Database connection.
 * @param string $roleName Role name.
 * @return int Role ID.
 */
function getReportPolicyRoleId(PDO $pdo, string $roleName): int
{
    $statement = $pdo->prepare(
        'SELECT id FROM roles WHERE name = :name LIMIT 1'
    );

    $statement->execute(['name' => $roleName]);

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            sprintf('Required test role "%s" was not found.', $roleName)
        );
    }

    return (int) $id;
}

/**
 * Find a seeded permission ID by name.
 *
 * @param PDO $pdo Database connection.
 * @param string $permissionName Permission name.
 * @return int Permission ID.
 */
function getReportPolicyPermissionId(
    PDO $pdo,
    string $permissionName
): int {
    $statement = $pdo->prepare(
        'SELECT id FROM permissions WHERE name = :name LIMIT 1'
    );

    $statement->execute(['name' => $permissionName]);

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            sprintf(
                'Required test permission "%s" was not found.',
                $permissionName
            )
        );
    }

    return (int) $id;
}

/**
 * Grant a permission to a role for the current test transaction.
 *
 * @param PDO $pdo Database connection.
 * @param int $roleId Role ID.
 * @param int $permissionId Permission ID.
 */
function grantReportPolicyPermission(
    PDO $pdo,
    int $roleId,
    int $permissionId
): void {
    $statement = $pdo->prepare(
        'INSERT INTO role_permissions (role_id, permission_id)
         VALUES (:role_id, :permission_id)
         ON CONFLICT (role_id, permission_id) DO NOTHING'
    );

    $statement->execute([
        'role_id' => $roleId,
        'permission_id' => $permissionId,
    ]);
}

/**
 * Evaluate a report policy action.
 *
 * @param int $userId User ID.
 * @param string $action Authorization action.
 * @param string|null $reportType Report type.
 * @return bool Whether access is allowed.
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

$pdo->beginTransaction();

try {
    $adminId = getReportPolicyUserId($pdo, 'admin');
    $userId = getReportPolicyUserId($pdo, 'user1');

    $userRoleId = getReportPolicyRoleId($pdo, 'user');

    $viewPermissionId = getReportPolicyPermissionId(
        $pdo,
        PermissionNames::REPORTS_VIEW
    );

    $exportPermissionId = getReportPolicyPermissionId(
        $pdo,
        PermissionNames::REPORTS_EXPORT
    );

    /*
     * Isolate the standard user permission scenarios from the seed data.
     * These changes are rolled back when the test finishes.
     */
    $removeUserReportPermissions = $pdo->prepare(
        'DELETE FROM role_permissions
         WHERE role_id = :role_id
           AND permission_id IN (:view_id, :export_id)'
    );

    $removeUserReportPermissions->execute([
        'role_id' => $userRoleId,
        'view_id' => $viewPermissionId,
        'export_id' => $exportPermissionId,
    ]);

    runReportPolicyTest(
        'User with reports.view can view reports',
        static function () use (
            $pdo,
            $userRoleId,
            $viewPermissionId,
            $userId
        ): void {
            grantReportPolicyPermission(
                $pdo,
                $userRoleId,
                $viewPermissionId
            );

            assertReportPolicyTrue(
                evaluateReportPolicy($userId, 'view'),
                'A user with reports.view should be allowed to view reports.'
            );
        }
    );

    runReportPolicyTest(
        'User without reports.view cannot view reports',
        static function () use (
            $pdo,
            $userRoleId,
            $viewPermissionId,
            $userId
        ): void {
            $statement = $pdo->prepare(
                'DELETE FROM role_permissions
                WHERE role_id = :role_id
                AND permission_id = :permission_id'
            );

            $statement->execute([
                'role_id' => $userRoleId,
                'permission_id' => $viewPermissionId,
            ]);

            assertReportPolicyTrue(
                !evaluateReportPolicy($userId, 'view'),
                'A user without reports.view must be denied.'
            );
        }
    );

    /*
     * The seeded admin role receives all seeded permissions.
     */
    runReportPolicyTest(
        'User with reports.export can export reports',
        static function () use ($adminId): void {
            assertReportPolicyTrue(
                evaluateReportPolicy($adminId, 'export'),
                'The seeded admin should be allowed to export reports.'
            );
        }
    );

    runReportPolicyTest(
        'reports.view alone does not permit exporting',
        static function () use ($userId): void {
            assertReportPolicyTrue(
                !evaluateReportPolicy($userId, 'export'),
                'View permission alone must not permit exporting.'
            );
        }
    );

    runReportPolicyTest(
        'reports.export alone does not permit viewing',
        static function () use (
            $pdo,
            $userRoleId,
            $exportPermissionId,
            $viewPermissionId,
            $userId
        ): void {
            $removeViewPermission = $pdo->prepare(
                'DELETE FROM role_permissions
                 WHERE role_id = :role_id
                   AND permission_id = :permission_id'
            );

            $removeViewPermission->execute([
                'role_id' => $userRoleId,
                'permission_id' => $viewPermissionId,
            ]);

            grantReportPolicyPermission(
                $pdo,
                $userRoleId,
                $exportPermissionId
            );

            assertReportPolicyTrue(
                evaluateReportPolicy($userId, 'export'),
                'The user should be allowed to export.'
            );

            assertReportPolicyTrue(
                !evaluateReportPolicy($userId, 'view'),
                'Export permission alone must not permit viewing.'
            );
        }
    );

    runReportPolicyTest(
        'Unknown authorization action is denied',
        static function () use ($adminId): void {
            assertReportPolicyTrue(
                !evaluateReportPolicy($adminId, 'delete'),
                'Unknown actions must be denied.'
            );
        }
    );

    runReportPolicyTest(
        'Unsupported report type is denied',
        static function () use ($adminId): void {
            assertReportPolicyTrue(
                !evaluateReportPolicy($adminId, 'view', 'unknown'),
                'Unsupported report types must be denied.'
            );
        }
    );

    runReportPolicyTest(
        'Missing report type is denied',
        static function () use ($adminId): void {
            assertReportPolicyTrue(
                !evaluateReportPolicy($adminId, 'view', null),
                'A missing report type must be denied.'
            );
        }
    );

    runReportPolicyTest(
        'Invalid user ID is rejected',
        static function (): void {
            try {
                evaluateReportPolicy(0, 'view');
            } catch (InvalidArgumentException) {
                return;
            }

            throw new RuntimeException(
                'Expected InvalidArgumentException for user ID zero.'
            );
        }
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo PHP_EOL;
echo sprintf(
    'Result: %d passed, %d failed.',
    $passed,
    $failed
) . PHP_EOL;

exit($failed === 0 ? 0 : 1);