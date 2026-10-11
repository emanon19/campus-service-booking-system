<?php

declare(strict_types=1);

use App\Database\Database;
use App\Repositories\ReportRepository;
use App\Support\ReportSearchCriteria;

require_once dirname(__DIR__) . '/bootstrap.php';

final class ReportRepositoryTest
{
    private PDO $pdo;
    private ReportRepository $repository;
    private int $userId;
    private int $resourceId;
    private int $inactiveResourceId;
    private int $slotId;
    private int $secondSlotId;
    private int $thirdSlotId;
    private int $bookingId;
    private int $secondBookingId;
    private int $thirdBookingId;
    private int $resourceTypeId;
    private int $locationId;

    public function run(): void
    {
        $this->pdo = Database::getInstance()->getConnection();
        $this->pdo->beginTransaction();

        try {
            $this->createFixtures();
            $this->repository = new ReportRepository();

            $this->testPeakHourSummaryCountsSlotsWithoutBookings();
            $this->testPeakHourSummaryExcludesInactiveResources();
            $this->testUsersOverLimitCountsDistinctUsers();
            $this->testPeakHourDetailsExcludeInactiveResources();

            echo "PASS: All ReportRepository peak-hour tests passed." . PHP_EOL;
        } catch (Throwable $exception) {
            echo 'FAIL: ' . $exception->getMessage() . PHP_EOL;
            throw $exception;
        } finally {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        }
    }

    private function createFixtures(): void
    {
        $suffix = bin2hex(random_bytes(5));

        $this->userId = $this->insertReturningId(
            'INSERT INTO users (
                username, email, password_hash, full_name, is_active
             ) VALUES (
                :username, :email, :password_hash, :full_name, TRUE
             ) RETURNING id',
            [
                'username' => 'report_test_' . $suffix,
                'email' => 'report_test_' . $suffix . '@example.test',
                'password_hash' => password_hash(
                    bin2hex(random_bytes(16)),
                    PASSWORD_DEFAULT
                ),
                'full_name' => 'Report Test User',
            ]
        );

        $this->locationId = $this->insertReturningId(
            'INSERT INTO locations (name, is_active)
             VALUES (:name, TRUE)
             RETURNING id',
            ['name' => 'Report Test Location ' . $suffix]
        );

        $this->resourceTypeId = $this->insertReturningId(
            'INSERT INTO resource_types (
                name, requires_approval, is_active
             ) VALUES (
                :name, FALSE, TRUE
             ) RETURNING id',
            ['name' => 'Report Test Type ' . $suffix]
        );

        $this->resourceId = $this->insertReturningId(
            'INSERT INTO resources (
                resource_type_id, location_id, name, code,
                status, is_active
             ) VALUES (
                :resource_type_id, :location_id, :name, :code,
                \'available\', TRUE
             ) RETURNING id',
            [
                'resource_type_id' => $this->resourceTypeId,
                'location_id' => $this->locationId,
                'name' => 'Active Report Resource ' . $suffix,
                'code' => 'RA-' . $suffix,
            ]
        );

        $this->inactiveResourceId = $this->insertReturningId(
            'INSERT INTO resources (
                resource_type_id, location_id, name, code,
                status, is_active
             ) VALUES (
                :resource_type_id, :location_id, :name, :code,
                \'inactive\', FALSE
             ) RETURNING id',
            [
                'resource_type_id' => $this->resourceTypeId,
                'location_id' => $this->locationId,
                'name' => 'Inactive Report Resource ' . $suffix,
                'code' => 'RI-' . $suffix,
            ]
        );

        $this->slotId = $this->insertSlot('2030-01-07', '09:00', '10:00', true);
        $this->secondSlotId = $this->insertSlot('2030-01-08', '09:00', '10:00', true);
        $this->thirdSlotId = $this->insertSlot('2030-01-09', '09:00', '10:00', true);

        $this->bookingId = $this->insertBooking(
            $this->userId,
            $this->resourceId,
            $this->slotId,
            'approved'
        );

        $this->secondBookingId = $this->insertBooking(
            $this->userId,
            $this->resourceId,
            $this->secondSlotId,
            'approved'
        );

        $this->thirdBookingId = $this->insertBooking(
            $this->userId,
            $this->inactiveResourceId,
            $this->thirdSlotId,
            'approved'
        );

        $this->insertPolicy('peak_hour_weekly_limit', '1');
    }

    private function testPeakHourSummaryCountsSlotsWithoutBookings(): void
    {
        $criteria = $this->criteria([
            'start_date' => '2030-01-07',
            'end_date' => '2030-01-09',
        ]);

        $summary = $this->repository->getPeakHourSummary($criteria);

        $this->assertSame(
            3,
            $summary['total_peak_slots'],
            'Peak-hour total should include peak slots without bookings.'
        );

        $this->assertSame(
            2,
            $summary['occupied_peak_slots'],
            'Occupied slots should count distinct resource-slot pairs.'
        );
    }

    private function testPeakHourSummaryExcludesInactiveResources(): void
    {
        $criteria = $this->criteria([
            'start_date' => '2030-01-07',
            'end_date' => '2030-01-09',
        ]);

        $summary = $this->repository->getPeakHourSummary($criteria);

        $this->assertSame(
            2,
            $summary['active_peak_bookings'],
            'Default peak-hour summary should exclude bookings on inactive resources.'
        );
    }

    private function testUsersOverLimitCountsDistinctUsers(): void
    {
        $criteria = $this->criteria([
            'start_date' => '2030-01-07',
            'end_date' => '2030-01-09',
        ]);

        $count = $this->repository->getUsersOverPeakHourLimit(
            $criteria,
            1
        );

        $this->assertSame(
            1,
            $count,
            'A user exceeding the limit in multiple weeks should only count once.'
        );
    }

    private function testPeakHourDetailsExcludeInactiveResources(): void
    {
        $criteria = $this->criteria([
            'start_date' => '2030-01-07',
            'end_date' => '2030-01-09',
        ]);

        $rows = $this->repository->getPeakHourDetails($criteria);

        $resourceIds = array_map(
            static fn (array $row): int => (int) $row['resource_id'],
            $rows
        );

        $this->assertTrue(
            !in_array($this->inactiveResourceId, $resourceIds, true),
            'Peak-hour details must exclude inactive resources by default.'
        );
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function criteria(array $filters): ReportSearchCriteria
    {
        return new ReportSearchCriteria($filters);
    }

    private function insertSlot(
        string $date,
        string $start,
        string $end,
        bool $isPeak
    ): int {
        return $this->insertReturningId(
            'INSERT INTO time_slots (
                slot_date, start_time, end_time, is_peak, is_active
             ) VALUES (
                :slot_date, :start_time, :end_time, :is_peak, TRUE
             ) RETURNING id',
            [
                'slot_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'is_peak' => $isPeak,
            ]
        );
    }

    private function insertBooking(
        int $userId,
        int $resourceId,
        int $slotId,
        string $status
    ): int {
        return $this->insertReturningId(
            'INSERT INTO bookings (
                user_id, resource_id, time_slot_id, purpose, status
             ) VALUES (
                :user_id, :resource_id, :time_slot_id, :purpose, :status
             ) RETURNING id',
            [
                'user_id' => $userId,
                'resource_id' => $resourceId,
                'time_slot_id' => $slotId,
                'purpose' => 'Report repository test',
                'status' => $status,
            ]
        );
    }

    private function insertPolicy(string $key, string $value): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO policies (policy_key, policy_value, is_active)
             VALUES (:policy_key, :policy_value, TRUE)
             ON CONFLICT (policy_key)
             DO UPDATE SET
                policy_value = EXCLUDED.policy_value,
                is_active = TRUE'
        );

        $statement->execute([
            'policy_key' => $key,
            'policy_value' => $value,
        ]);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function insertReturningId(
        string $sql,
        array $parameters
    ): int {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    private function assertSame(
        mixed $expected,
        mixed $actual,
        string $message
    ): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' Expected: ' . var_export($expected, true)
                . '; actual: ' . var_export($actual, true)
            );
        }

        echo 'PASS: ' . $message . PHP_EOL;
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }

        echo 'PASS: ' . $message . PHP_EOL;
    }
}

(new ReportRepositoryTest())->run();