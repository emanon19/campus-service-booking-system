<?php

declare(strict_types=1);

/**
 * Booking approval workflow integration tests.
 *
 * Run from the project root:
 * php tests/Integration/BookingApprovalWorkflowTest.php
 *
 * Requires the existing schema and .env database configuration.
 * Test records are uniquely identified and removed in finally.
 */

use App\Core\Result;
use App\Database\Database;
use App\Policies\ApprovalPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\BookingApprovalRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingStatusHistoryRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\BookingApprovalService;
use App\Support\Transaction;
use App\Validators\ApprovalValidator;

require_once dirname(__DIR__) . '/bootstrap.php';

final class BookingApprovalWorkflowTest
{
    private PDO $db;
    private Transaction $transaction;
    private BookingApprovalService $service;

    /** @var array<int, int> */
    private array $bookingIds = [];

    /** @var array<int, int> */
    private array $resourceIds = [];

    /** @var array<int, int> */
    private array $timeSlotIds = [];

    /** @var array<int, int> */
    private array $locationIds = [];

    /** @var array<int, int> */
    private array $resourceTypeIds = [];

    /** @var array<int, int> */
    private array $userIds = [];

    /** @var array<int, array{role_id:int, permission_id:int}> */
    private array $rolePermissionGrantsAdded = [];

    private int $supervisorId;
    private int $otherSupervisorId;
    private int $adminId;
    private int $userId;

    private int $passed = 0;
    private int $failed = 0;
    private int $skipped = 0;

    public function run(): int
    {
        try {
            $this->db = Database::getInstance()->getConnection();

            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
                throw new RuntimeException('These tests require PostgreSQL.');
            }

            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $this->prepareAuthorizationFixtures();

            $this->transaction = new Transaction($this->db);

            $authorization = new AuthorizationService(
                new RoleRepository(),
                new PermissionRepository()
            );

            $this->service = new BookingApprovalService(
                new BookingRepository(),
                new BookingApprovalRepository(),
                new BookingStatusHistoryRepository(),
                new ApprovalValidator(),
                new PolicyEngine(),
                new ApprovalPolicy($authorization),
                $this->transaction
            );

            $this->testSupervisorCanApproveAssignedResource();
            $this->testSupervisorCannotApproveUnassignedResource();
            $this->testAdminCanApproveAndReject();
            $this->testUnauthorizedUserIsDenied();
            $this->testRejectionReasonIsRequired();
            $this->testDuplicateDecisionIsRejected();
            $this->testConcurrentDecisionLocking();
            $this->testTransactionRollback();
            $this->testEventsRunOnlyAfterCommit();
            $this->testApiResultErrorContract();
        } catch (Throwable $exception) {
            $this->fail(
                'Test setup',
                $exception::class . ': ' . $exception->getMessage()
            );
        } finally {
            $this->cleanup();
        }

        echo PHP_EOL;
        echo sprintf(
            "Results: %d passed, %d failed, %d skipped\n",
            $this->passed,
            $this->failed,
            $this->skipped
        );

        return $this->failed > 0 ? 1 : 0;
    }

    private function testSupervisorCanApproveAssignedResource(): void
    {
        $this->test('16.11.1 Supervisor can approve assigned resource', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            $result = $this->decide(
                $fixture['booking_id'],
                $this->supervisorId,
                'approve'
            );

            $this->assertSuccess($result, 'Expected supervisor approval to succeed.');

            $booking = $this->fetchBooking($fixture['booking_id']);
            $approval = $this->fetchApproval($fixture['booking_id']);

            $this->assertSame('approved', $booking['status'], 'Booking status should be approved.');
            $this->assertSame('approved', $approval['status'], 'Approval status should be approved.');
            $this->assertNotEmpty($approval['decided_at'], 'Approval should have a decision timestamp.');
        });
    }

    private function testSupervisorCannotApproveUnassignedResource(): void
    {
        $this->test('16.11.2 Supervisor cannot approve unassigned resource', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            $denied = false;

            try {
                $result = $this->decide(
                    $fixture['booking_id'],
                    $this->otherSupervisorId,
                    'approve'
                );

                $denied = $result->isFailure();
            } catch (\App\Exceptions\BusinessRuleException $exception) {
                $denied = true;
            }

            $this->assertTrue($denied, 'Unassigned supervisor must be denied.');

            $this->assertSame(
                'pending',
                $this->fetchBooking($fixture['booking_id'])['status'],
                'Denied decision must not change booking status.'
            );

            $this->assertSame(
                'pending',
                $this->fetchApproval($fixture['booking_id'])['status'],
                'Denied decision must not change approval status.'
            );
        });
    }

    private function testAdminCanApproveAndReject(): void
    {
        $this->test('16.11.3 Admin can approve and reject eligible bookings', function (): void {
            $approveFixture = $this->createBookingFixture($this->supervisorId);

            $approveResult = $this->decide(
                $approveFixture['booking_id'],
                $this->adminId,
                'approve'
            );

            $this->assertSuccess($approveResult, 'Admin should be able to approve.');

            $this->assertSame(
                'approved',
                $this->fetchBooking($approveFixture['booking_id'])['status']
            );

            $rejectFixture = $this->createBookingFixture($this->supervisorId);

            $rejectResult = $this->decide(
                $rejectFixture['booking_id'],
                $this->adminId,
                'reject',
                'Test rejection reason'
            );

            $this->assertSuccess($rejectResult, 'Admin should be able to reject.');

            $this->assertSame(
                'rejected',
                $this->fetchBooking($rejectFixture['booking_id'])['status']
            );

            $this->assertSame(
                'Test rejection reason',
                $this->fetchApproval($rejectFixture['booking_id'])['comment']
            );
        });
    }

    private function testUnauthorizedUserIsDenied(): void
    {
        $this->test('16.11.4 Unauthorized user is denied', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            $denied = false;

            try {
                $result = $this->decide(
                    $fixture['booking_id'],
                    $this->userId,
                    'approve'
                );

                $denied = $result->isFailure();
            } catch (\App\Exceptions\BusinessRuleException $exception) {
                $denied = true;
            }

            $this->assertTrue($denied, 'Regular user must not approve bookings.');

            $this->assertSame(
                'pending',
                $this->fetchBooking($fixture['booking_id'])['status'],
                'Denied decision must not change booking status.'
            );

            $this->assertSame(
                'pending',
                $this->fetchApproval($fixture['booking_id'])['status'],
                'Denied decision must not change approval status.'
            );
        });
    }

    private function testRejectionReasonIsRequired(): void
    {
        $this->test('16.11.5 Rejection reason is required', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            try {
                $this->decide(
                    $fixture['booking_id'],
                    $this->supervisorId,
                    'reject',
                    ''
                );

                throw new \RuntimeException(
                    'Expected ValidationException when rejection reason is empty.'
                );
            } catch (\App\Exceptions\ValidationException) {
                // Expected validation failure.
            }

            $this->assertSame(
                'pending',
                $this->fetchBooking($fixture['booking_id'])['status'],
                'Invalid rejection must not change booking status.'
            );

            $this->assertSame(
                'pending',
                $this->fetchApproval($fixture['booking_id'])['status'],
                'Invalid rejection must not change approval status.'
            );
        });
    }

    private function testDuplicateDecisionIsRejected(): void
    {
        $this->test('16.11.6 Duplicate decisions are rejected safely', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            $first = $this->decide(
                $fixture['booking_id'],
                $this->supervisorId,
                'approve'
            );

            $this->assertSuccess($first);

            $second = $this->decide(
                $fixture['booking_id'],
                $this->supervisorId,
                'reject',
                'A later decision must not overwrite the first.'
            );

            $this->assertFailure($second, 'A second decision must fail.');

            $this->assertSame(
                'approved',
                $this->fetchBooking($fixture['booking_id'])['status'],
                'The original booking decision must remain unchanged.'
            );

            $this->assertSame(
                'approved',
                $this->fetchApproval($fixture['booking_id'])['status'],
                'The original approval decision must remain unchanged.'
            );
        });
    }

    private function testConcurrentDecisionLocking(): void
    {
        $this->test('16.11.7 PostgreSQL row lock blocks a second connection', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);
            $secondConnection = $this->newConnection();

            $this->db->beginTransaction();

            try {
                $statement = $this->db->prepare(
                    'SELECT id FROM bookings WHERE id = :id FOR UPDATE'
                );
                $statement->execute(['id' => $fixture['booking_id']]);

                $secondConnection->beginTransaction();
                $secondConnection->exec("SET LOCAL lock_timeout = '300ms'");

                $blocked = false;

                try {
                    $statement = $secondConnection->prepare(
                        'SELECT id FROM bookings WHERE id = :id FOR UPDATE'
                    );
                    $statement->execute(['id' => $fixture['booking_id']]);
                } catch (PDOException $exception) {
                    $blocked = $exception->getCode() === '55P03';
                }

                $this->assertTrue(
                    $blocked,
                    'The second connection should time out waiting for the row lock.'
                );
            } finally {
                if ($secondConnection->inTransaction()) {
                    $secondConnection->rollBack();
                }

                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
        });
    }

    private function testTransactionRollback(): void
    {
        $this->test('16.11.8 Transaction rollback preserves consistent state', function (): void {
            $fixture = $this->createBookingFixture($this->supervisorId);

            $this->db->beginTransaction();

            try {
                $this->db->prepare(
                    "UPDATE bookings SET status = 'approved' WHERE id = :id"
                )->execute(['id' => $fixture['booking_id']]);

                $this->db->rollBack();
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                throw $exception;
            }

            $this->assertSame(
                'pending',
                $this->fetchBooking($fixture['booking_id'])['status'],
                'Rolled-back changes must not persist.'
            );

            $this->assertSame(
                'pending',
                $this->fetchApproval($fixture['booking_id'])['status'],
                'Approval state must remain consistent after rollback.'
            );
        });
    }

    private function testEventsRunOnlyAfterCommit(): void
    {
        $this->test('16.11.9 After-commit callbacks respect transaction outcome', function (): void {
            $committedCallbackRan = false;

            $this->transaction->run(function () use (&$committedCallbackRan): void {
                $this->transaction->afterCommit(
                    static function () use (&$committedCallbackRan): void {
                        $committedCallbackRan = true;
                    }
                );

                $this->assertFalse(
                    $committedCallbackRan,
                    'Callback must not run before the transaction commits.'
                );
            });

            $this->assertTrue(
                $committedCallbackRan,
                'Callback should run after successful commit.'
            );

            $rolledBackCallbackRan = false;

            try {
                $this->transaction->run(function () use (&$rolledBackCallbackRan): void {
                    $this->transaction->afterCommit(
                        static function () use (&$rolledBackCallbackRan): void {
                            $rolledBackCallbackRan = true;
                        }
                    );

                    throw new RuntimeException('Intentional rollback test.');
                });
            } catch (RuntimeException $exception) {
                $this->assertSame(
                    'Intentional rollback test.',
                    $exception->getMessage()
                );
            }

            $this->assertFalse(
                $rolledBackCallbackRan,
                'Callback must not run after rollback.'
            );
        });
    }

    private function testApiResultErrorContract(): void
    {
        $this->test('16.11.10 Result exposes a consistent API error contract', function (): void {
            $result = Result::failure(
                'The booking was not found.',
                'BOOKING_NOT_FOUND',
                []
            );

            $this->assertTrue($result->isFailure());
            $this->assertFalse($result->isSuccess());
            $this->assertSame('BOOKING_NOT_FOUND', $result->errorCode());
            $this->assertSame('The booking was not found.', $result->message());
            $this->assertIsArray($result->errors());
        });
    }

    /**
     * @return array{booking_id:int,resource_id:int,time_slot_id:int}
     */
    private function createBookingFixture(int $assignedSupervisorId): array
    {
        $suffix = bin2hex(random_bytes(6));

        $resourceTypeId = $this->insertId(
            <<<'SQL'
                INSERT INTO resource_types (name, description, requires_approval, is_active)
                VALUES (:name, :description, TRUE, TRUE)
                RETURNING id
            SQL,
            [
                'name' => 'Approval Test Type ' . $suffix,
                'description' => 'Temporary approval workflow test resource type.',
            ]
        );
        $this->resourceTypeIds[] = $resourceTypeId;

        $locationId = $this->insertId(
            <<<'SQL'
                INSERT INTO locations (name, building, floor, room_number, is_active)
                VALUES (:name, :building, :floor, :room_number, TRUE)
                RETURNING id
            SQL,
            [
                'name' => 'Approval Test Location ' . $suffix,
                'building' => 'Test Building',
                'floor' => '1',
                'room_number' => $suffix,
            ]
        );
        $this->locationIds[] = $locationId;

        $resourceId = $this->insertId(
            <<<'SQL'
                INSERT INTO resources
                    (resource_type_id, location_id, name, code, description, capacity, status, is_active)
                VALUES
                    (:type_id, :location_id, :name, :code, :description, 10, 'available', TRUE)
                RETURNING id
            SQL,
            [
                'type_id' => $resourceTypeId,
                'location_id' => $locationId,
                'name' => 'Approval Test Resource ' . $suffix,
                'code' => 'APR-' . strtoupper($suffix),
                'description' => 'Temporary approval workflow test resource.',
            ]
        );
        $this->resourceIds[] = $resourceId;

        $this->execute(
            <<<'SQL'
                INSERT INTO resource_supervisors (resource_id, supervisor_id)
                VALUES (:resource_id, :supervisor_id)
            SQL,
            [
                'resource_id' => $resourceId,
                'supervisor_id' => $assignedSupervisorId,
            ]
        );

        $dayOffset = 100 + count($this->timeSlotIds);

        $timeSlotId = $this->insertId(
            <<<'SQL'
                INSERT INTO time_slots
                    (slot_date, start_time, end_time, is_peak, is_active)
                VALUES
                    (CURRENT_DATE + CAST(:day_offset AS INTEGER),
                    '10:00',
                    '11:00',
                    FALSE,
                    TRUE)
                RETURNING id
            SQL,
            [
                'day_offset' => $dayOffset,
            ]
        );
        $this->timeSlotIds[] = $timeSlotId;

        $bookingId = $this->insertId(
            <<<'SQL'
                INSERT INTO bookings (user_id, resource_id, time_slot_id, purpose, status)
                VALUES (:user_id, :resource_id, :time_slot_id, :purpose, 'pending')
                RETURNING id
            SQL,
            [
                'user_id' => $this->userId,
                'resource_id' => $resourceId,
                'time_slot_id' => $timeSlotId,
                'purpose' => 'Approval workflow integration test',
            ]
        );
        $this->bookingIds[] = $bookingId;

        $this->execute(
            <<<'SQL'
                INSERT INTO booking_approvals (booking_id, supervisor_id, status)
                VALUES (:booking_id, :supervisor_id, 'pending')
            SQL,
            [
                'booking_id' => $bookingId,
                'supervisor_id' => $assignedSupervisorId,
            ]
        );

        return [
            'booking_id' => $bookingId,
            'resource_id' => $resourceId,
            'time_slot_id' => $timeSlotId,
        ];
    }

    private function prepareAuthorizationFixtures(): void
    {
        $this->supervisorId = $this->createUser('supervisor');
        $this->otherSupervisorId = $this->createUser('supervisor');
        $this->adminId = $this->createUser('admin');
        $this->userId = $this->createUser('user');

        $roleIds = $this->fetchRoleIds();
        $permissionIds = $this->ensureApprovalPermissions();

        foreach ([
            [$this->supervisorId, $roleIds['supervisor']],
            [$this->otherSupervisorId, $roleIds['supervisor']],
            [$this->adminId, $roleIds['admin']],
            [$this->userId, $roleIds['user']],
        ] as [$userId, $roleId]) {
            $this->execute(
                'INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id) ON CONFLICT DO NOTHING',
                ['user_id' => $userId, 'role_id' => $roleId]
            );
        }

        foreach ($permissionIds as $permissionId) {
            foreach ([$roleIds['supervisor'], $roleIds['admin']] as $roleId) {
                $statement = $this->db->prepare(
                    'SELECT 1 FROM role_permissions
                    WHERE role_id = :role_id
                    AND permission_id = :permission_id'
                );

                $statement->execute([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);

                if ($statement->fetchColumn() !== false) {
                    continue;
                }

                $this->execute(
                    'INSERT INTO role_permissions (role_id, permission_id)
                    VALUES (:role_id, :permission_id)
                    ON CONFLICT DO NOTHING',
                    [
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]
                );

                $this->rolePermissionGrantsAdded[] = [
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ];
            }
        }
    }

    private function createUser(string $role): int
    {
        $suffix = bin2hex(random_bytes(6));

        $id = $this->insertId(
            <<<'SQL'
                INSERT INTO users
                    (username, email, password_hash, full_name, is_active)
                VALUES
                    (:username, :email, :password_hash, :full_name, TRUE)
                RETURNING id
            SQL,
            [
                'username' => 'approval_test_' . $role . '_' . $suffix,
                'email' => 'approval_test_' . $role . '_' . $suffix . '@example.invalid',
                'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                'full_name' => 'Approval Test ' . ucfirst($role),
            ]
        );

        $this->userIds[] = $id;

        return $id;
    }

    /**
     * @return array<string, int>
     */
    private function fetchRoleIds(): array
    {
        $rows = $this->db->query(
            "SELECT id, name FROM roles WHERE name IN ('user', 'supervisor', 'admin')"
        )->fetchAll(PDO::FETCH_ASSOC);

        $roles = [];

        foreach ($rows as $row) {
            $roles[(string) $row['name']] = (int) $row['id'];
        }

        foreach (['user', 'supervisor', 'admin'] as $requiredRole) {
            if (!isset($roles[$requiredRole])) {
                throw new RuntimeException(
                    "Missing role '{$requiredRole}'. Run the development seed SQL first."
                );
            }
        }

        return $roles;
    }

    /**
     * @return array<int, int>
     */
    private function ensureApprovalPermissions(): array
    {
        $names = [
            'approvals.view',
            'approvals.approve',
            'approvals.reject',
        ];

        $ids = [];

        foreach ($names as $name) {
            $statement = $this->db->prepare(
                'SELECT id FROM permissions WHERE name = :name LIMIT 1'
            );
            $statement->execute(['name' => $name]);
            $id = $statement->fetchColumn();

            if ($id === false) {
                throw new RuntimeException(
                    "Missing permission '{$name}'. Run the development seed SQL first."
                );
            }

            $ids[] = (int) $id;
        }

        return $ids;
    }

    private function decide(
        int $bookingId,
        int $userId,
        string $action,
        ?string $comment = null
    ): Result {
        return $this->service->execute([
            'action' => $action,
            'user_id' => $userId,
            'booking_id' => $bookingId,
            'comment' => $comment,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchBooking(int $bookingId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM bookings WHERE id = :id'
        );
        $statement->execute(['id' => $bookingId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            throw new RuntimeException("Booking {$bookingId} was not found.");
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchApproval(int $bookingId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM booking_approvals WHERE booking_id = :booking_id'
        );
        $statement->execute(['booking_id' => $bookingId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            throw new RuntimeException("Approval for booking {$bookingId} was not found.");
        }

        return $row;
    }

    private function newConnection(): PDO
    {
        $environment = $_ENV;

        $host = $environment['DB_HOST'] ?? '127.0.0.1';
        $port = $environment['DB_PORT'] ?? '5432';
        $database = $environment['DB_DATABASE'] ?? $environment['DB_NAME'] ?? '';
        $username = $environment['DB_USERNAME'] ?? $environment['DB_USER'] ?? '';
        $password = $environment['DB_PASSWORD'] ?? '';

        if ($database === '' || $username === '') {
            throw new RuntimeException('DB_DATABASE and DB_USERNAME must be configured.');
        }

        return new PDO(
            "pgsql:host={$host};port={$port};dbname={$database}",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    private function insertId(string $sql, array $parameters = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    private function execute(string $sql, array $parameters = []): void
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
    }

    private function assertSuccess(Result $result, string $message = 'Expected successful result.'): void
    {
        $this->assertTrue($result->isSuccess(), $message . ' ' . $result->message());
    }

    private function assertFailure(Result $result, string $message = 'Expected failed result.'): void
    {
        $this->assertTrue($result->isFailure(), $message);
    }

    private function assertSame(
        mixed $expected,
        mixed $actual,
        string $message = ''
    ): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($message !== '' ? $message . ' ' : '')
                . 'Expected ' . var_export($expected, true)
                . ', got ' . var_export($actual, true) . '.'
            );
        }
    }

    private function assertTrue(bool $condition, string $message = 'Assertion failed.'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $condition, string $message = 'Assertion failed.'): void
    {
        $this->assertTrue(!$condition, $message);
    }

    private function assertNotEmpty(mixed $value, string $message = 'Expected a non-empty value.'): void
    {
        $this->assertTrue(!empty($value), $message);
    }

    private function assertIsArray(mixed $value, string $message = 'Expected an array.'): void
    {
        $this->assertTrue(is_array($value), $message);
    }

    private function test(string $name, callable $callback): void
    {
        try {
            $callback();
            $this->passed++;
            echo "[PASS] {$name}" . PHP_EOL;
        } catch (Throwable $exception) {
            $this->fail($name, $exception::class . ': ' . $exception->getMessage());
        }
    }

    private function fail(string $name, string $message): void
    {
        $this->failed++;
        fwrite(STDERR, "[FAIL] {$name}: {$message}" . PHP_EOL);
    }


    private function cleanup(): void
    {
        if (!isset($this->db) || !$this->db instanceof PDO) {
            return;
        }

        try {
            foreach ($this->bookingIds as $bookingId) {
                $this->execute(
                    'DELETE FROM booking_status_history WHERE booking_id = :id',
                    ['id' => $bookingId]
                );
                $this->execute(
                    'DELETE FROM booking_approvals WHERE booking_id = :id',
                    ['id' => $bookingId]
                );
                $this->execute(
                    'DELETE FROM bookings WHERE id = :id',
                    ['id' => $bookingId]
                );
            }

            foreach ($this->resourceIds as $resourceId) {
                $this->execute(
                    'DELETE FROM resource_supervisors WHERE resource_id = :id',
                    ['id' => $resourceId]
                );
                $this->execute(
                    'DELETE FROM resources WHERE id = :id',
                    ['id' => $resourceId]
                );
            }

            foreach ($this->timeSlotIds as $id) {
                $this->execute(
                    'DELETE FROM time_slots WHERE id = :id',
                    ['id' => $id]
                );
            }

            foreach ($this->locationIds as $id) {
                $this->execute(
                    'DELETE FROM locations WHERE id = :id',
                    ['id' => $id]
                );
            }

            foreach ($this->resourceTypeIds as $id) {
                $this->execute(
                    'DELETE FROM resource_types WHERE id = :id',
                    ['id' => $id]
                );
            }

            foreach ($this->rolePermissionGrantsAdded as $grant) {
                $this->execute(
                    'DELETE FROM role_permissions
                    WHERE role_id = :role_id
                    AND permission_id = :permission_id',
                    $grant
                );
            }

            foreach ($this->userIds as $id) {
                $this->execute(
                    'DELETE FROM user_roles WHERE user_id = :id',
                    ['id' => $id]
                );
                $this->execute(
                    'DELETE FROM users WHERE id = :id',
                    ['id' => $id]
                );
            }
        } catch (Throwable $exception) {
            fwrite(
                STDERR,
                '[WARN] Test fixture cleanup failed: '
                . $exception->getMessage()
                . PHP_EOL
            );
            $this->failed++;
        }
    }
}

exit((new BookingApprovalWorkflowTest())->run());