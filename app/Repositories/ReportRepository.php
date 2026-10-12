<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\ReportSearchCriteria;
use PDO;

final class ReportRepository extends BaseRepository
{
    use UserActivityReportQueries;
    protected string $table = 'bookings';

    private const BOOKING_STATUSES = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
        'completed',
    ];

    private const APPROVAL_STATUSES = [
        'pending',
        'approved',
        'rejected',
    ];

    private const BOOKING_SORT_COLUMNS = [
        'booking_id' => 'b.id',
        'slot_date' => 'ts.slot_date',
        'status' => 'b.status',
        'created_at' => 'b.created_at',
        'resource_name' => 'r.name',
        'resource_code' => 'r.code',
        'user_name' => 'u.full_name',
        'purpose' => 'b.purpose',
    ];

    private const RESOURCE_SORT_COLUMNS = [
        'resource_id' => 'r.id',
        'resource_name' => 'r.name',
        'resource_code' => 'r.code',
        'resource_status' => 'r.status',
        'resource_type_name' => 'rt.name',
        'location_name' => 'l.name',
        'booking_count' => 'booking_count',
        'approved_booking_count' => 'approved_booking_count',
        'occupied_slots' => 'occupied_slots',
    ];

    private const APPROVAL_SORT_COLUMNS = [
        'approval_id' => 'ba.id',
        'booking_id' => 'b.id',
        'slot_date' => 'ts.slot_date',
        'approval_status' => 'ba.status',
        'booking_status' => 'b.status',
        'created_at' => 'ba.created_at',
        'decided_at' => 'ba.decided_at',
        'supervisor_name' => 'su.full_name',
        'resource_name' => 'r.name',
        'user_name' => 'u.full_name',
    ];

    private const PEAK_SORT_COLUMNS = [
        'booking_id' => 'b.id',
        'slot_date' => 'ts.slot_date',
        'resource_name' => 'r.name',
        'resource_code' => 'r.code',
        'user_name' => 'u.full_name',
        'status' => 'b.status',
        'created_at' => 'b.created_at',
    ];

    /**
     * Retrieve booking counts grouped by booking status.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, int>
     */
    public function getBookingSummary(ReportSearchCriteria $criteria): array
    {
        $filters = $this->buildBookingFilters($criteria, 'bs');
        $sql = '
            SELECT
                COUNT(*)::int AS total_bookings,
                COUNT(*) FILTER (WHERE b.status = \'pending\')::int AS pending,
                COUNT(*) FILTER (WHERE b.status = \'approved\')::int AS approved,
                COUNT(*) FILTER (WHERE b.status = \'rejected\')::int AS rejected,
                COUNT(*) FILTER (WHERE b.status = \'cancelled\')::int AS cancelled,
                COUNT(*) FILTER (WHERE b.status = \'completed\')::int AS completed
            FROM bookings b
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            WHERE ' . $filters['where'];

        $row = $this->fetchOne($sql, $filters['parameters']);

        $byStatus = [];
        foreach (self::BOOKING_STATUSES as $status) {
            $byStatus[$status] = (int) ($row[$status] ?? 0);
        }

        return [
            'total_bookings' => (int) ($row['total_bookings'] ?? 0),
            'by_status' => $byStatus,
        ];
    }

    /**
     * Retrieve paginated booking report rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getBookingDetails(ReportSearchCriteria $criteria): array
    {
        $filters = $this->buildBookingFilters($criteria, 'bd');

        $sql = '
            SELECT
                b.id AS booking_id,
                b.user_id,
                u.full_name AS user_name,
                u.email AS user_email,
                b.resource_id,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.id AS resource_type_id,
                rt.name AS resource_type_name,
                l.id AS location_id,
                l.name AS location_name,
                b.time_slot_id,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                ts.is_peak,
                b.purpose,
                b.status,
                b.created_at,
                b.updated_at,
                b.cancelled_at
            FROM bookings b
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            WHERE ' . $filters['where'] . '
            ORDER BY ' . $this->buildBookingOrderBy($criteria) . '
            LIMIT :bd_limit OFFSET :bd_offset';

        $parameters = $filters['parameters'];
        $parameters['bd_limit'] = $criteria->limit();
        $parameters['bd_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count booking report rows for pagination.
     *
     * @param ReportSearchCriteria $criteria
     * @return int
     */
    public function countBookingDetails(ReportSearchCriteria $criteria): int
    {
        $filters = $this->buildBookingFilters($criteria, 'bc');

        $row = $this->fetchOne(
            'SELECT COUNT(*)::int AS total
             FROM bookings b
             INNER JOIN time_slots ts ON ts.id = b.time_slot_id
             INNER JOIN resources r ON r.id = b.resource_id
             INNER JOIN resource_types rt ON rt.id = r.resource_type_id
             INNER JOIN locations l ON l.id = r.location_id
             INNER JOIN users u ON u.id = b.user_id
             WHERE ' . $filters['where'],
            $filters['parameters']
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Retrieve resource utilization totals and grouped breakdowns.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getResourceUtilizationSummary(
        ReportSearchCriteria $criteria
    ): array {
        $resourceFilters = $this->buildResourceFilters($criteria, 'rs');
        $bookingFilters = $this->buildResourceBookingConditions($criteria, 'rb');

        $sql = '
            WITH resource_stats AS (
                SELECT
                    r.id AS resource_id,
                    r.resource_type_id,
                    r.location_id,
                    r.status AS resource_status,
                    COALESCE(bs.booking_count, 0)::int AS booking_count,
                    COALESCE(bs.approved_booking_count, 0)::int
                        AS approved_booking_count,
                    COALESCE(bs.occupied_slots, 0)::int AS occupied_slots
                FROM resources r
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id
                LEFT JOIN LATERAL (
                    SELECT
                        COUNT(*)::int AS booking_count,
                        COUNT(*) FILTER (
                            WHERE b.status = \'approved\'
                        )::int AS approved_booking_count,
                        COUNT(DISTINCT (b.resource_id, b.time_slot_id))
                            FILTER (
                                WHERE b.status IN (\'pending\', \'approved\')
                            )::int AS occupied_slots
                    FROM bookings b
                    INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                    INNER JOIN users u ON u.id = b.user_id
                    WHERE b.resource_id = r.id
                      AND ' . $bookingFilters['where'] . '
                ) bs ON TRUE
                WHERE ' . $resourceFilters['where'] . '
            )
            SELECT
                COUNT(*)::int AS total_resources,
                COUNT(*) FILTER (
                    WHERE booking_count > 0
                )::int AS resources_with_bookings,
                COUNT(*) FILTER (
                    WHERE booking_count = 0
                )::int AS resources_without_bookings,
                COALESCE(SUM(occupied_slots), 0)::int AS occupied_slots
            FROM resource_stats';

        $parameters = array_merge(
            $bookingFilters['parameters'],
            $resourceFilters['parameters']
        );

        $row = $this->fetchOne($sql, $parameters);

        return [
            'total_resources' => (int) ($row['total_resources'] ?? 0),
            'resources_with_bookings' => (int) ($row['resources_with_bookings'] ?? 0),
            'resources_without_bookings' => (int) ($row['resources_without_bookings'] ?? 0),
            'occupied_slots' => (int) ($row['occupied_slots'] ?? 0),
            'by_type' => $this->fetchResourceGroupCounts(
                $criteria,
                'type',
                'rg_type'
            ),
            'by_location' => $this->fetchResourceGroupCounts(
                $criteria,
                'location',
                'rg_location'
            ),
            'by_status' => $this->fetchResourceGroupCounts(
                $criteria,
                'status',
                'rg_status'
            ),
        ];
    }

    /**
     * Retrieve paginated resource utilization rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getResourceUtilizationDetails(
        ReportSearchCriteria $criteria
    ): array {
        $resourceFilters = $this->buildResourceFilters($criteria, 'rd');
        $bookingFilters = $this->buildResourceBookingConditions($criteria, 'rdb');

        $sql = '
            SELECT
                r.id AS resource_id,
                r.name AS resource_name,
                r.code AS resource_code,
                r.status AS resource_status,
                r.is_active,
                rt.id AS resource_type_id,
                rt.name AS resource_type_name,
                l.id AS location_id,
                l.name AS location_name,
                COALESCE(bs.booking_count, 0)::int AS booking_count,
                COALESCE(bs.approved_booking_count, 0)::int
                    AS approved_booking_count,
                COALESCE(bs.occupied_slots, 0)::int AS occupied_slots
            FROM resources r
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            LEFT JOIN LATERAL (
                SELECT
                    COUNT(*)::int AS booking_count,
                    COUNT(*) FILTER (
                        WHERE b.status = \'approved\'
                    )::int AS approved_booking_count,
                    COUNT(DISTINCT (b.resource_id, b.time_slot_id))
                        FILTER (
                            WHERE b.status IN (\'pending\', \'approved\')
                        )::int AS occupied_slots
                FROM bookings b
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE b.resource_id = r.id
                  AND ' . $bookingFilters['where'] . '
            ) bs ON TRUE
            WHERE ' . $resourceFilters['where'] . '
            ORDER BY ' . $this->buildResourceOrderBy($criteria) . '
            LIMIT :rd_limit OFFSET :rd_offset';

        $parameters = array_merge(
            $bookingFilters['parameters'],
            $resourceFilters['parameters']
        );
        $parameters['rd_limit'] = $criteria->limit();
        $parameters['rd_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count resource utilization report rows for pagination.
     *
     * @param ReportSearchCriteria $criteria
     * @return int
     */
    public function countResourceUtilizationDetails(
        ReportSearchCriteria $criteria
    ): int {
        $filters = $this->buildResourceFilters($criteria, 'rc');

        $row = $this->fetchOne(
            'SELECT COUNT(*)::int AS total
             FROM resources r
             INNER JOIN resource_types rt ON rt.id = r.resource_type_id
             INNER JOIN locations l ON l.id = r.location_id
             WHERE ' . $filters['where'],
            $filters['parameters']
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Retrieve approval counts, supervisor workload, and average turnaround.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getApprovalSummary(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildApprovalFilters($criteria, 'as');

        $sql = '
            SELECT
                COUNT(*)::int AS total_approvals,
                COUNT(*) FILTER (
                    WHERE ba.status = \'pending\'
                )::int AS pending,
                COUNT(*) FILTER (
                    WHERE ba.status = \'approved\'
                )::int AS approved,
                COUNT(*) FILTER (
                    WHERE ba.status = \'rejected\'
                )::int AS rejected,
                COALESCE(
                    AVG(
                        EXTRACT(EPOCH FROM (ba.decided_at - ba.created_at))
                    ) FILTER (WHERE ba.decided_at IS NOT NULL),
                    0
                )::numeric(14, 2) AS average_turnaround_seconds
            FROM booking_approvals ba
            INNER JOIN bookings b ON b.id = ba.booking_id
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            INNER JOIN users su ON su.id = ba.supervisor_id
            WHERE ' . $filters['where'];

        $row = $this->fetchOne($sql, $filters['parameters']);

        $byStatus = [];
        foreach (self::APPROVAL_STATUSES as $status) {
            $byStatus[$status] = (int) ($row[$status] ?? 0);
        }

        return [
            'total_approvals' => (int) ($row['total_approvals'] ?? 0),
            'pending' => $byStatus['pending'],
            'approved' => $byStatus['approved'],
            'rejected' => $byStatus['rejected'],
            'by_status' => $byStatus,
            'average_turnaround_seconds' =>
                (float) ($row['average_turnaround_seconds'] ?? 0),
            'by_supervisor' => $this->getApprovalCountsBySupervisor($criteria),
        ];
    }

    /**
     * Retrieve approval counts grouped by supervisor.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getApprovalCountsBySupervisor(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildApprovalFilters($criteria, 'ab');

        $sql = '
            SELECT
                ba.supervisor_id,
                su.full_name AS supervisor_name,
                COUNT(*)::int AS total_approvals,
                COUNT(*) FILTER (
                    WHERE ba.status = \'pending\'
                )::int AS pending,
                COUNT(*) FILTER (
                    WHERE ba.status = \'approved\'
                )::int AS approved,
                COUNT(*) FILTER (
                    WHERE ba.status = \'rejected\'
                )::int AS rejected,
                COALESCE(
                    AVG(
                        EXTRACT(EPOCH FROM (ba.decided_at - ba.created_at))
                    ) FILTER (WHERE ba.decided_at IS NOT NULL),
                    0
                )::numeric(14, 2) AS average_turnaround_seconds
            FROM booking_approvals ba
            INNER JOIN bookings b ON b.id = ba.booking_id
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            INNER JOIN users su ON su.id = ba.supervisor_id
            WHERE ' . $filters['where'] . '
            GROUP BY ba.supervisor_id, su.full_name
            ORDER BY su.full_name ASC, ba.supervisor_id ASC';

        return $this->fetchAll($sql, $filters['parameters']);
    }

    /**
     * Retrieve paginated approval report rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getApprovalDetails(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildApprovalFilters($criteria, 'ad');

        $sql = '
            SELECT
                ba.id AS approval_id,
                ba.booking_id,
                ba.supervisor_id,
                su.full_name AS supervisor_name,
                ba.status AS approval_status,
                ba.comment AS approval_comment,
                ba.created_at AS approval_created_at,
                ba.updated_at AS approval_updated_at,
                ba.decided_at,
                b.user_id,
                u.full_name AS user_name,
                u.email AS user_email,
                b.resource_id,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.id AS resource_type_id,
                rt.name AS resource_type_name,
                l.id AS location_id,
                l.name AS location_name,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                b.status AS booking_status,
                b.purpose
            FROM booking_approvals ba
            INNER JOIN bookings b ON b.id = ba.booking_id
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            INNER JOIN users su ON su.id = ba.supervisor_id
            WHERE ' . $filters['where'] . '
            ORDER BY ' . $this->buildApprovalOrderBy($criteria) . '
            LIMIT :ad_limit OFFSET :ad_offset';

        $parameters = $filters['parameters'];
        $parameters['ad_limit'] = $criteria->limit();
        $parameters['ad_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count approval report rows for pagination.
     *
     * @param ReportSearchCriteria $criteria
     * @return int
     */
    public function countApprovalDetails(
        ReportSearchCriteria $criteria
    ): int {
        $filters = $this->buildApprovalFilters($criteria, 'ac');

        $row = $this->fetchOne(
            'SELECT COUNT(*)::int AS total
             FROM booking_approvals ba
             INNER JOIN bookings b ON b.id = ba.booking_id
             INNER JOIN time_slots ts ON ts.id = b.time_slot_id
             INNER JOIN resources r ON r.id = b.resource_id
             INNER JOIN resource_types rt ON rt.id = r.resource_type_id
             INNER JOIN locations l ON l.id = r.location_id
             INNER JOIN users u ON u.id = b.user_id
             INNER JOIN users su ON su.id = ba.supervisor_id
             WHERE ' . $filters['where'],
            $filters['parameters']
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Retrieve peak-hour occupancy metrics and users exceeding the weekly limit.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getPeakHourSummary(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $criteria->filters();
        $slotConditions = ['ts.is_peak = TRUE'];
        $slotParameters = [];

        if ($criteria->startDate() !== null) {
            $slotConditions[] = 'ts.slot_date >= :peak_summary_start_date';
            $slotParameters['peak_summary_start_date'] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $slotConditions[] = 'ts.slot_date <= :peak_summary_end_date';
            $slotParameters['peak_summary_end_date'] = $criteria->endDate();
        }

        $slotRow = $this->fetchOne(
            'SELECT COUNT(*)::int AS total_peak_slots
            FROM time_slots ts
            WHERE ' . implode(' AND ', $slotConditions),
            $slotParameters
        );

        $bookingFilters = $this->buildPeakBookingFilters(
            $criteria,
            'peak_summary'
        );

        $occupiedRow = $this->fetchOne(
            'SELECT
                COUNT(DISTINCT (b.resource_id, b.time_slot_id))::int
                    AS occupied_peak_slots,
                COUNT(*)::int AS active_peak_bookings
            FROM bookings b
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            WHERE ts.is_peak = TRUE
            AND b.status IN (\'pending\', \'approved\')
            AND ' . $bookingFilters['where'],
            $bookingFilters['parameters']
        );

        $weeklyLimit = $this->getPeakHourWeeklyLimit();

        return [
            'total_peak_slots' => (int) ($slotRow['total_peak_slots'] ?? 0),
            'occupied_peak_slots' =>
                (int) ($occupiedRow['occupied_peak_slots'] ?? 0),
            'active_peak_bookings' =>
                (int) ($occupiedRow['active_peak_bookings'] ?? 0),
            'weekly_limit' => $weeklyLimit,
            'users_over_limit' => $this->getUsersOverPeakHourLimit(
                $criteria,
                $weeklyLimit
            ),
        ];
    }

    /**
     * Retrieve paginated active peak-hour booking rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getPeakHourDetails(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildPeakBookingFilters($criteria, 'pd');

        $sql = '
            SELECT
                b.id AS booking_id,
                b.user_id,
                u.full_name AS user_name,
                u.email AS user_email,
                b.resource_id,
                r.name AS resource_name,
                r.code AS resource_code,
                rt.id AS resource_type_id,
                rt.name AS resource_type_name,
                l.id AS location_id,
                l.name AS location_name,
                b.time_slot_id,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                b.purpose,
                b.status,
                b.created_at
            FROM bookings b
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            WHERE ts.is_peak = TRUE
              AND b.status IN (\'pending\', \'approved\')
              AND ' . $filters['where'] . '
            ORDER BY ' . $this->buildPeakOrderBy($criteria) . '
            LIMIT :pd_limit OFFSET :pd_offset';

        $parameters = $filters['parameters'];
        $parameters['pd_limit'] = $criteria->limit();
        $parameters['pd_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count active peak-hour booking rows for pagination.
     *
     * @param ReportSearchCriteria $criteria
     * @return int
     */
    public function countPeakHourDetails(
        ReportSearchCriteria $criteria
    ): int {
        $filters = $this->buildPeakBookingFilters($criteria, 'pc');

        $row = $this->fetchOne(
            'SELECT COUNT(*)::int AS total
             FROM bookings b
             INNER JOIN time_slots ts ON ts.id = b.time_slot_id
             INNER JOIN resources r ON r.id = b.resource_id
             INNER JOIN resource_types rt ON rt.id = r.resource_type_id
             INNER JOIN locations l ON l.id = r.location_id
             INNER JOIN users u ON u.id = b.user_id
             WHERE ts.is_peak = TRUE
               AND b.status IN (\'pending\', \'approved\')
               AND ' . $filters['where'],
            $filters['parameters']
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Retrieve weekly peak-hour usage totals grouped by user and ISO week.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getPeakHourWeeklyUsage(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildPeakBookingFilters($criteria, 'pw');

        $sql = '
            SELECT
                b.user_id,
                u.full_name AS user_name,
                DATE_TRUNC(\'week\', ts.slot_date)::date AS week_start,
                COUNT(DISTINCT (b.resource_id, b.time_slot_id))::int
                    AS peak_booking_count
            FROM bookings b
            INNER JOIN time_slots ts ON ts.id = b.time_slot_id
            INNER JOIN resources r ON r.id = b.resource_id
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            INNER JOIN users u ON u.id = b.user_id
            WHERE ts.is_peak = TRUE
              AND b.status IN (\'pending\', \'approved\')
              AND ' . $filters['where'] . '
            GROUP BY
                b.user_id,
                u.full_name,
                DATE_TRUNC(\'week\', ts.slot_date)::date
            ORDER BY week_start DESC, u.full_name ASC';

        return $this->fetchAll($sql, $filters['parameters']);
    }

    /**
     * Retrieve the configured weekly peak-hour booking limit.
     *
     * @return int
     */
    public function getPeakHourWeeklyLimit(): int
    {
        $row = $this->fetchOne(
            'SELECT policy_value
             FROM policies
             WHERE policy_key = :peak_policy_key
               AND is_active = TRUE
             LIMIT 1',
            ['peak_policy_key' => 'peak_hour_weekly_limit']
        );

        $value = filter_var(
            $row['policy_value'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        return $value === false || $value === null ? 2 : $value;
    }

    /**
     * Count distinct users who exceed the weekly peak-hour booking limit.
     *
     * @param ReportSearchCriteria $criteria
     * @param int $weeklyLimit
     * @return int
     */
    public function getUsersOverPeakHourLimit(
        ReportSearchCriteria $criteria,
        int $weeklyLimit
    ): int {
        $filters = $this->buildPeakBookingFilters($criteria, 'peak_limit');

        $sql = '
            SELECT COUNT(DISTINCT weekly_usage.user_id)::int AS total
            FROM (
                SELECT
                    b.user_id,
                    DATE_TRUNC(\'week\', ts.slot_date)::date AS week_start
                FROM bookings b
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                INNER JOIN resources r ON r.id = b.resource_id
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE ts.is_peak = TRUE
                AND b.status IN (\'pending\', \'approved\')
                AND ' . $filters['where'] . '
                GROUP BY
                    b.user_id,
                    DATE_TRUNC(\'week\', ts.slot_date)::date
                HAVING COUNT(
                    DISTINCT (b.resource_id, b.time_slot_id)
                ) > :peak_limit_weekly_limit
            ) weekly_usage';

        $parameters = $filters['parameters'];
        $parameters['peak_limit_weekly_limit'] = $weeklyLimit;

        $row = $this->fetchOne($sql, $parameters);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Retrieve grouped resource counts for the utilization summary.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $group
     * @param string $prefix
     * @return array<int, array<string, mixed>>
     */
    private function fetchResourceGroupCounts(
        ReportSearchCriteria $criteria,
        string $group,
        string $prefix
    ): array {
        $groupColumns = [
            'type' => [
                'id' => 'rt.id',
                'name' => 'rt.name',
            ],
            'location' => [
                'id' => 'l.id',
                'name' => 'l.name',
            ],
            'status' => [
                'id' => 'r.status',
                'name' => 'r.status',
            ],
        ];

        if (!isset($groupColumns[$group])) {
            throw new \InvalidArgumentException('Unsupported resource grouping.');
        }

        $filters = $this->buildResourceFilters($criteria, $prefix);
        $columns = $groupColumns[$group];

        $sql = '
            SELECT
                ' . $columns['id'] . ' AS group_id,
                ' . $columns['name'] . ' AS group_name,
                COUNT(*)::int AS total_resources
            FROM resources r
            INNER JOIN resource_types rt ON rt.id = r.resource_type_id
            INNER JOIN locations l ON l.id = r.location_id
            WHERE ' . $filters['where'] . '
            GROUP BY ' . $columns['id'] . ', ' . $columns['name'] . '
            ORDER BY ' . $columns['name'] . ' ASC';

        return $this->fetchAll($sql, $filters['parameters']);
    }

    /**
     * Build booking filters shared by booking, approval, and peak reports.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildBookingFilters(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $criteria->filters();
        $conditions = ['1 = 1'];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $key = $prefix . '_start_date';
            $conditions[] = 'ts.slot_date >= :' . $key;
            $parameters[$key] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $key = $prefix . '_end_date';
            $conditions[] = 'ts.slot_date <= :' . $key;
            $parameters[$key] = $criteria->endDate();
        }

        if ($criteria->status() !== null) {
            $key = $prefix . '_booking_status';
            $conditions[] = 'b.status = :' . $key;
            $parameters[$key] = $criteria->status();
        }

        foreach ([
            'resource_id' => 'b.resource_id',
            'resource_type_id' => 'r.resource_type_id',
            'location_id' => 'r.location_id',
            'user_id' => 'b.user_id',
        ] as $filterKey => $column) {
            $value = $filters[$filterKey] ?? null;

            if ($value !== null && $value !== '') {
                $key = $prefix . '_' . $filterKey;
                $conditions[] = $column . ' = :' . $key;
                $parameters[$key] = $value;
            }
        }

        if (!empty($filters['supervisor_id'])) {
            $key = $prefix . '_supervisor_id';
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors report_rs
                WHERE report_rs.resource_id = b.resource_id
                  AND report_rs.supervisor_id = :' . $key . '
            )';
            $parameters[$key] = $filters['supervisor_id'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters,
        ];
    }

    /**
     * Build resource-level filters, including inactive-resource handling.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildResourceFilters(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $criteria->filters();
        $conditions = ['1 = 1'];
        $parameters = [];

        if (!$criteria->includeInactive()) {
            $conditions[] = 'r.is_active = TRUE';
        }

        foreach ([
            'resource_id' => 'r.id',
            'resource_type_id' => 'r.resource_type_id',
            'location_id' => 'r.location_id',
        ] as $filterKey => $column) {
            $value = $filters[$filterKey] ?? null;

            if ($value !== null && $value !== '') {
                $key = $prefix . '_' . $filterKey;
                $conditions[] = $column . ' = :' . $key;
                $parameters[$key] = $value;
            }
        }

        if (!empty($filters['supervisor_id'])) {
            $key = $prefix . '_supervisor_id';
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors report_rs
                WHERE report_rs.resource_id = r.id
                  AND report_rs.supervisor_id = :' . $key . '
            )';
            $parameters[$key] = $filters['supervisor_id'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters,
        ];
    }

    /**
     * Build booking filters used inside resource utilization aggregates.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildResourceBookingConditions(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $criteria->filters();
        $conditions = ['1 = 1'];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $key = $prefix . '_start_date';
            $conditions[] = 'ts.slot_date >= :' . $key;
            $parameters[$key] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $key = $prefix . '_end_date';
            $conditions[] = 'ts.slot_date <= :' . $key;
            $parameters[$key] = $criteria->endDate();
        }

        if ($criteria->status() !== null) {
            $key = $prefix . '_booking_status';
            $conditions[] = 'b.status = :' . $key;
            $parameters[$key] = $criteria->status();
        }

        if (!empty($filters['user_id'])) {
            $key = $prefix . '_user_id';
            $conditions[] = 'b.user_id = :' . $key;
            $parameters[$key] = $filters['user_id'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters,
        ];
    }

    /**
     * Build filters for approval reports.
     *
     * The shared status filter applies to the booking status.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildApprovalFilters(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $criteria->filters();
        $conditions = ['1 = 1'];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $key = $prefix . '_start_date';
            $conditions[] = 'ts.slot_date >= :' . $key;
            $parameters[$key] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $key = $prefix . '_end_date';
            $conditions[] = 'ts.slot_date <= :' . $key;
            $parameters[$key] = $criteria->endDate();
        }

        if ($criteria->status() !== null) {
            $key = $prefix . '_booking_status';
            $conditions[] = 'b.status = :' . $key;
            $parameters[$key] = $criteria->status();
        }

        foreach ([
            'resource_id' => 'b.resource_id',
            'resource_type_id' => 'r.resource_type_id',
            'location_id' => 'r.location_id',
            'user_id' => 'b.user_id',
        ] as $filterKey => $column) {
            $value = $filters[$filterKey] ?? null;

            if ($value !== null && $value !== '') {
                $key = $prefix . '_' . $filterKey;
                $conditions[] = $column . ' = :' . $key;
                $parameters[$key] = $value;
            }
        }

        if (!empty($filters['supervisor_id'])) {
            $key = $prefix . '_supervisor_id';
            $conditions[] = 'ba.supervisor_id = :' . $key;
            $parameters[$key] = $filters['supervisor_id'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters,
        ];
    }


    /**
     * Build filters for peak-hour booking reports.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildPeakBookingFilters(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $this->buildBookingFilters($criteria, $prefix);

        if (!$criteria->includeInactive()) {
            $filters['where'] .= ' AND r.is_active = TRUE';
        }

        return $filters;
    }

    /**
     * Build a safe ORDER BY clause for booking details.
     *
     * @param ReportSearchCriteria $criteria
     * @return string
     */
    private function buildBookingOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        return $this->buildOrderBy(
            $criteria,
            self::BOOKING_SORT_COLUMNS,
            'ts.slot_date'
        );
    }

    /**
     * Build a safe ORDER BY clause for resource details.
     *
     * @param ReportSearchCriteria $criteria
     * @return string
     */
    private function buildResourceOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        return $this->buildOrderBy(
            $criteria,
            self::RESOURCE_SORT_COLUMNS,
            'r.name'
        );
    }

    /**
     * Build a safe ORDER BY clause for approval details.
     *
     * @param ReportSearchCriteria $criteria
     * @return string
     */
    private function buildApprovalOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        return $this->buildOrderBy(
            $criteria,
            self::APPROVAL_SORT_COLUMNS,
            'ba.created_at'
        );
    }

    /**
     * Build a safe ORDER BY clause for peak-hour details.
     *
     * @param ReportSearchCriteria $criteria
     * @return string
     */
    private function buildPeakOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        return $this->buildOrderBy(
            $criteria,
            self::PEAK_SORT_COLUMNS,
            'ts.slot_date'
        );
    }

    /**
     * Resolve sort columns exclusively through an allowlist.
     *
     * @param ReportSearchCriteria $criteria
     * @param array<string, string> $allowedColumns
     * @param string $defaultColumn
     * @return string
     */
    private function buildOrderBy(
        ReportSearchCriteria $criteria,
        array $allowedColumns,
        string $defaultColumn
    ): string {
        $requestedSort = $criteria->sortBy();
        $column = $requestedSort !== null
            ? ($allowedColumns[$requestedSort] ?? $defaultColumn)
            : $defaultColumn;

        $direction = strtoupper($criteria->sortDirection()) === 'ASC'
            ? 'ASC'
            : 'DESC';

        return $column . ' ' . $direction;
    }
}