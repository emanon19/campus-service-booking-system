<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;

final class DashboardRepository extends BaseRepository
{
    private const MAX_LIST_LIMIT = 10;

    /**
     * Count bookings by persisted status.
     *
     * @param int|null $userId Restrict counts to a booking owner.
     * @param int|null $supervisorId Restrict counts to assigned resources.
     * @return array<string, int>
     */
    public function countBookingsByStatus(
        ?int $userId = null,
        ?int $supervisorId = null
    ): array {
        $this->assertScope($userId, $supervisorId);

        $sql = 'SELECT b.status, COUNT(*) AS total
                FROM bookings b';
        $conditions = [];
        $parameters = [];

        if ($supervisorId !== null) {
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors rs
                WHERE rs.resource_id = b.resource_id
                    AND rs.supervisor_id = :supervisor_id
            )';
            $parameters['supervisor_id'] = $supervisorId;
        }

        if ($userId !== null) {
            $conditions[] = 'b.user_id = :user_id';
            $parameters['user_id'] = $userId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY b.status';

        $counts = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'completed' => 0,
        ];

        foreach ($this->fetchAll($sql, $parameters) as $row) {
            $status = (string) $row['status'];

            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['total'];
            }
        }

        return $counts;
    }

    /**
     * Retrieve upcoming active bookings owned by a user.
     *
     * @param int $userId Booking owner.
     * @param int $limit Maximum number of records.
     * @return array<int, array<string, mixed>>
     */
    public function findUpcomingBookingsForUser(
        int $userId,
        int $limit = 5
    ): array {
        $this->assertPositiveId($userId, 'User ID');
        $this->assertLimit($limit);

        return $this->fetchAll(
            $this->bookingDetailsSql() . '
             WHERE b.user_id = :user_id
                AND b.status IN (:pending_status, :approved_status)
                AND (
                    ts.slot_date > CURRENT_DATE
                    OR (
                        ts.slot_date = CURRENT_DATE
                        AND ts.start_time >= LOCALTIME
                    )
                )
             ORDER BY
                ts.slot_date ASC,
                ts.start_time ASC,
                b.id ASC
             LIMIT :limit',
            [
                'user_id' => $userId,
                'pending_status' => 'pending',
                'approved_status' => 'approved',
                'limit' => $limit,
            ]
        );
    }

    /**
     * Retrieve recently created bookings within the requested scope.
     *
     * @param int|null $userId Restrict records to a booking owner.
     * @param int|null $supervisorId Restrict records to assigned resources.
     * @param int $limit Maximum number of records.
     * @return array<int, array<string, mixed>>
     */
    public function findRecentBookings(
        ?int $userId = null,
        ?int $supervisorId = null,
        int $limit = 5
    ): array {
        $this->assertScope($userId, $supervisorId);
        $this->assertLimit($limit);

        $sql = $this->bookingDetailsSql();
        $conditions = [];
        $parameters = ['limit' => $limit];

        if ($userId !== null) {
            $conditions[] = 'b.user_id = :user_id';
            $parameters['user_id'] = $userId;
        }

        if ($supervisorId !== null) {
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors rs
                WHERE rs.resource_id = b.resource_id
                    AND rs.supervisor_id = :supervisor_id
            )';
            $parameters['supervisor_id'] = $supervisorId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY b.created_at DESC, b.id DESC
                  LIMIT :limit';

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count approval records by persisted approval status.
     *
     * @param int|null $supervisorId Restrict records to an assigned supervisor.
     * @return array<string, int>
     */
    public function countApprovalsByStatus(
        ?int $supervisorId = null
    ): array {
        if ($supervisorId !== null) {
            $this->assertPositiveId($supervisorId, 'Supervisor ID');
        }

        $sql = 'SELECT status, COUNT(*) AS total
                FROM booking_approvals';
        $parameters = [];

        if ($supervisorId !== null) {
            $sql .= ' WHERE supervisor_id = :supervisor_id';
            $parameters['supervisor_id'] = $supervisorId;
        }

        $sql .= ' GROUP BY status';

        $counts = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        foreach ($this->fetchAll($sql, $parameters) as $row) {
            $status = (string) $row['status'];

            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['total'];
            }
        }

        return $counts;
    }

    /**
     * Count pending approvals whose associated bookings are still pending.
     *
     * @param int|null $supervisorId Restrict records to an assigned supervisor.
     * @return int
     */
    public function countPendingApprovals(
        ?int $supervisorId = null
    ): int {
        if ($supervisorId !== null) {
            $this->assertPositiveId($supervisorId, 'Supervisor ID');
        }

        $sql = 'SELECT COUNT(*)
                FROM booking_approvals ba
                INNER JOIN bookings b
                    ON b.id = ba.booking_id
                WHERE ba.status = :approval_status
                    AND b.status = :booking_status';

        $parameters = [
            'approval_status' => 'pending',
            'booking_status' => 'pending',
        ];

        if ($supervisorId !== null) {
            $sql .= ' AND ba.supervisor_id = :supervisor_id';
            $parameters['supervisor_id'] = $supervisorId;
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    /**
     * Retrieve pending bookings requiring this supervisor's decision.
     *
     * @param int $supervisorId Supervisor identifier.
     * @param int $limit Maximum number of records.
     * @return array<int, array<string, mixed>>
     */
    public function findPendingApprovalsForSupervisor(
        int $supervisorId,
        int $limit = 5
    ): array {
        $this->assertPositiveId($supervisorId, 'Supervisor ID');
        $this->assertLimit($limit);

        return $this->fetchAll(
            'SELECT
                ba.id AS approval_id,
                ba.booking_id,
                ba.supervisor_id,
                ba.status AS approval_status,
                ba.created_at AS approval_created_at,
                b.user_id,
                b.purpose,
                b.status AS booking_status,
                u.full_name AS requester_name,
                u.email AS requester_email,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.name AS resource_type_name,
                l.name AS location_name,
                ts.slot_date,
                ts.start_time,
                ts.end_time
             FROM booking_approvals ba
             INNER JOIN bookings b
                ON b.id = ba.booking_id
             INNER JOIN users u
                ON u.id = b.user_id
             INNER JOIN resources r
                ON r.id = b.resource_id
             INNER JOIN resource_types rt
                ON rt.id = r.resource_type_id
             INNER JOIN locations l
                ON l.id = r.location_id
             INNER JOIN time_slots ts
                ON ts.id = b.time_slot_id
             WHERE ba.supervisor_id = :supervisor_id
                AND ba.status = :approval_status
                AND b.status = :booking_status
             ORDER BY
                ts.slot_date ASC,
                ts.start_time ASC,
                ba.id ASC
             LIMIT :limit',
            [
                'supervisor_id' => $supervisorId,
                'approval_status' => 'pending',
                'booking_status' => 'pending',
                'limit' => $limit,
            ]
        );
    }

    /**
     * Retrieve recent approval decisions made by this supervisor.
     *
     * @param int $supervisorId Supervisor identifier.
     * @param int $limit Maximum number of records.
     * @return array<int, array<string, mixed>>
     */
    public function findRecentApprovalDecisionsForSupervisor(
        int $supervisorId,
        int $limit = 5
    ): array {
        $this->assertPositiveId($supervisorId, 'Supervisor ID');
        $this->assertLimit($limit);

        return $this->fetchAll(
            'SELECT
                ba.id AS approval_id,
                ba.booking_id,
                ba.supervisor_id,
                ba.status AS approval_status,
                ba.comment AS approval_comment,
                ba.decided_at,
                ba.updated_at AS approval_updated_at,
                b.user_id,
                b.purpose,
                b.status AS booking_status,
                u.full_name AS requester_name,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.name AS resource_type_name,
                l.name AS location_name,
                ts.slot_date,
                ts.start_time,
                ts.end_time
             FROM booking_approvals ba
             INNER JOIN bookings b
                ON b.id = ba.booking_id
             INNER JOIN users u
                ON u.id = b.user_id
             INNER JOIN resources r
                ON r.id = b.resource_id
             INNER JOIN resource_types rt
                ON rt.id = r.resource_type_id
             INNER JOIN locations l
                ON l.id = r.location_id
             INNER JOIN time_slots ts
                ON ts.id = b.time_slot_id
             WHERE ba.supervisor_id = :supervisor_id
                AND ba.status IN (:approved_status, :rejected_status)
             ORDER BY
                COALESCE(ba.decided_at, ba.updated_at) DESC,
                ba.id DESC
             LIMIT :limit',
            [
                'supervisor_id' => $supervisorId,
                'approved_status' => 'approved',
                'rejected_status' => 'rejected',
                'limit' => $limit,
            ]
        );
    }

        /**
     * Count all users and their assigned application roles.
     *
     * @return array<string, int>
     */
    public function countUsersByRole(): array
    {
        $row = $this->fetchOne(
            'SELECT
                COUNT(DISTINCT u.id) AS total,
                COUNT(DISTINCT u.id) FILTER (
                    WHERE r.name = :user_role
                ) AS regular_users,
                COUNT(DISTINCT u.id) FILTER (
                    WHERE r.name = :supervisor_role
                ) AS supervisors,
                COUNT(DISTINCT u.id) FILTER (
                    WHERE r.name = :admin_role
                ) AS administrators
             FROM users u
             LEFT JOIN user_roles ur
                ON ur.user_id = u.id
             LEFT JOIN roles r
                ON r.id = ur.role_id',
            [
                'user_role' => 'user',
                'supervisor_role' => 'supervisor',
                'admin_role' => 'admin',
            ]
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'regular_users' => (int) ($row['regular_users'] ?? 0),
            'supervisors' => (int) ($row['supervisors'] ?? 0),
            'administrators' => (int) ($row['administrators'] ?? 0),
        ];
    }

    /**
     * Retrieve pending approval records across the whole system.
     *
     * This method is intended for the administrator dashboard.
     *
     * @param int $limit Maximum number of records.
     * @return array<int, array<string, mixed>>
     */
    public function findPendingApprovalsForAdmin(
        int $limit = 5
    ): array {
        $this->assertLimit($limit);

        return $this->fetchAll(
            'SELECT
                ba.id AS approval_id,
                ba.booking_id,
                ba.supervisor_id,
                ba.status AS approval_status,
                ba.created_at AS approval_created_at,
                b.user_id,
                b.purpose,
                b.status AS booking_status,
                u.full_name AS requester_name,
                u.email AS requester_email,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.name AS resource_type_name,
                l.name AS location_name,
                ts.slot_date,
                ts.start_time,
                ts.end_time
             FROM booking_approvals ba
             INNER JOIN bookings b
                ON b.id = ba.booking_id
             INNER JOIN users u
                ON u.id = b.user_id
             INNER JOIN resources r
                ON r.id = b.resource_id
             INNER JOIN resource_types rt
                ON rt.id = r.resource_type_id
             INNER JOIN locations l
                ON l.id = r.location_id
             INNER JOIN time_slots ts
                ON ts.id = b.time_slot_id
             WHERE ba.status = :approval_status
                AND b.status = :booking_status
             ORDER BY
                ts.slot_date ASC,
                ts.start_time ASC,
                ba.id ASC
             LIMIT :limit',
            [
                'approval_status' => 'pending',
                'booking_status' => 'pending',
                'limit' => $limit,
            ]
        );
    }

    /**
     * Count resources by operational status.
     *
     * @return array<string, int>
     */
    public function countResources(): array
    {
        $row = $this->fetchOne(
            'SELECT
                COUNT(*) AS total,
                COUNT(*) FILTER (
                    WHERE is_active = TRUE
                ) AS active,
                COUNT(*) FILTER (
                    WHERE is_active = TRUE AND status = :available_status
                ) AS available,
                COUNT(*) FILTER (
                    WHERE status = :maintenance_status
                ) AS maintenance,
                COUNT(*) FILTER (
                    WHERE status = :inactive_status OR is_active = FALSE
                ) AS inactive
             FROM resources',
            [
                'available_status' => 'available',
                'maintenance_status' => 'maintenance',
                'inactive_status' => 'inactive',
            ]
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'active' => (int) ($row['active'] ?? 0),
            'available' => (int) ($row['available'] ?? 0),
            'maintenance' => (int) ($row['maintenance'] ?? 0),
            'inactive' => (int) ($row['inactive'] ?? 0),
        ];
    }

    /**
     * Build the shared booking-details query.
     *
     * @return string SQL query.
     */
    private function bookingDetailsSql(): string
    {
        return 'SELECT
                    b.id AS booking_id,
                    b.user_id,
                    b.resource_id,
                    b.time_slot_id,
                    b.purpose,
                    b.status,
                    b.created_at,
                    r.name AS resource_name,
                    r.code AS resource_code,
                    rt.name AS resource_type_name,
                    l.name AS location_name,
                    ts.slot_date,
                    ts.start_time,
                    ts.end_time
                FROM bookings b
                INNER JOIN resources r
                    ON r.id = b.resource_id
                INNER JOIN resource_types rt
                    ON rt.id = r.resource_type_id
                INNER JOIN locations l
                    ON l.id = r.location_id
                INNER JOIN time_slots ts
                    ON ts.id = b.time_slot_id';
    }

    private function assertScope(
        ?int $userId,
        ?int $supervisorId
    ): void {
        if ($userId !== null) {
            $this->assertPositiveId($userId, 'User ID');
        }

        if ($supervisorId !== null) {
            $this->assertPositiveId($supervisorId, 'Supervisor ID');
        }

        if ($userId !== null && $supervisorId !== null) {
            throw new InvalidArgumentException(
                'Specify either a user scope or a supervisor scope, not both.'
            );
        }
    }

    private function assertPositiveId(int $id, string $name): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be greater than zero.', $name)
            );
        }
    }

    private function assertLimit(int $limit): void
    {
        if ($limit < 1 || $limit > self::MAX_LIST_LIMIT) {
            throw new InvalidArgumentException(
                sprintf(
                    'Dashboard list limit must be between 1 and %d.',
                    self::MAX_LIST_LIMIT
                )
            );
        }
    }
}