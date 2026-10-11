<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\ReportSearchCriteria;
use InvalidArgumentException;

final class ReportRepository extends BaseRepository
{
    protected string $table = 'bookings';

    private const BOOKING_STATUSES = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
        'completed',
    ];

    private const DETAIL_SORT_COLUMNS = [
        'booking_id' => 'b.id',
        'slot_date' => 'ts.slot_date',
        'status' => 'b.status',
        'created_at' => 'b.created_at',
        'resource_name' => 'r.name',
        'resource_code' => 'r.code',
        'user_name' => 'u.full_name',
        'purpose' => 'b.purpose',
    ];

    /**
     * Return booking totals and counts grouped by status.
     *
     * Activity dates are based on the booked slot, not booking creation time.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{
     *     total_bookings: int,
     *     by_status: array{
     *         pending: int,
     *         approved: int,
     *         rejected: int,
     *         cancelled: int,
     *         completed: int
     *     }
     * }
     */
    public function getBookingSummary(
        ReportSearchCriteria $criteria
    ): array {
        [$where, $parameters] = $this->buildBookingFilters($criteria);

        $sql = 'SELECT
                    b.status,
                    COUNT(*) AS booking_count
                FROM bookings b
                INNER JOIN time_slots ts
                    ON ts.id = b.time_slot_id
                INNER JOIN resources r
                    ON r.id = b.resource_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY b.status';

        $byStatus = array_fill_keys(
            self::BOOKING_STATUSES,
            0
        );

        $total = 0;

        foreach ($this->fetchAll($sql, $parameters) as $row) {
            $status = (string) $row['status'];
            $count = (int) $row['booking_count'];

            if (array_key_exists($status, $byStatus)) {
                $byStatus[$status] = $count;
                $total += $count;
            }
        }

        return [
            'total_bookings' => $total,
            'by_status' => $byStatus,
        ];
    }

    /**
     * Return paginated booking details for a report.
     *
     * The total count is intentionally calculated separately so summary
     * aggregates are not affected by detail pagination.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array<int, array<string, mixed>>
     */
    public function getBookingDetails(
        ReportSearchCriteria $criteria
    ): array {
        [$where, $parameters] = $this->buildBookingFilters($criteria);

        $sql = 'SELECT
                    b.id AS booking_id,
                    b.user_id,
                    u.full_name AS user_name,
                    u.email AS user_email,
                    b.resource_id,
                    r.name AS resource_name,
                    r.code AS resource_code,
                    r.resource_type_id,
                    rt.name AS resource_type_name,
                    r.location_id,
                    l.name AS location_name,
                    b.time_slot_id,
                    ts.slot_date,
                    ts.start_time,
                    ts.end_time,
                    ts.is_peak,
                    b.purpose,
                    b.status,
                    b.created_at,
                    b.updated_at
                FROM bookings b
                INNER JOIN users u
                    ON u.id = b.user_id
                INNER JOIN resources r
                    ON r.id = b.resource_id
                INNER JOIN resource_types rt
                    ON rt.id = r.resource_type_id
                INNER JOIN locations l
                    ON l.id = r.location_id
                INNER JOIN time_slots ts
                    ON ts.id = b.time_slot_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY '
            . $this->buildBookingOrderBy($criteria)
            . ', b.id DESC
            LIMIT :report_limit
            OFFSET :report_offset';

        $parameters['report_limit'] = $criteria->limit();
        $parameters['report_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count booking details matching the report filters.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return int
     */
    public function countBookingDetails(
        ReportSearchCriteria $criteria
    ): int {
        [$where, $parameters] = $this->buildBookingFilters($criteria);

        $sql = 'SELECT COUNT(*)
                FROM bookings b
                INNER JOIN time_slots ts
                    ON ts.id = b.time_slot_id
                INNER JOIN resources r
                    ON r.id = b.resource_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    /**
     * Build parameterized filters shared by booking report queries.
     *
     * Resource and user visibility scopes must also be enforced by the
     * report service before repository queries are executed.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function buildBookingFilters(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $criteria->filters();
        $where = [];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $where[] = 'ts.slot_date >= :report_start_date';
            $parameters['report_start_date'] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $where[] = 'ts.slot_date <= :report_end_date';
            $parameters['report_end_date'] = $criteria->endDate();
        }

        $columnFilters = [
            'status' => ['b.status', $criteria->status()],
            'resource_id' => ['b.resource_id', $filters['resource_id'] ?? null],
            'resource_type_id' => ['r.resource_type_id', $filters['resource_type_id'] ?? null],
            'location_id' => ['r.location_id', $filters['location_id'] ?? null],
            'user_id' => ['b.user_id', $filters['user_id'] ?? null],
        ];

        foreach ($columnFilters as $filter => [$column, $value]) {
            if ($value === null) {
                continue;
            }

            $parameter = 'report_filter_' . $filter;

            $where[] = $column . ' = :' . $parameter;
            $parameters[$parameter] = $value;
        }

        if (($filters['supervisor_id'] ?? null) !== null) {
            $where[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors rs
                WHERE rs.resource_id = b.resource_id
                  AND rs.supervisor_id = :report_supervisor_id
            )';

            $parameters['report_supervisor_id'] = $filters['supervisor_id'];
        }

        return [$where, $parameters];
    }

    /**
     * Build a whitelisted, deterministic booking detail sort clause.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return string
     */
    private function buildBookingOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        $sortBy = $criteria->sortBy() ?? 'slot_date';

        if (!isset(self::DETAIL_SORT_COLUMNS[$sortBy])) {
            throw new InvalidArgumentException(
                sprintf(
                    'Unsupported booking report sort column: %s',
                    $sortBy
                )
            );
        }

        $direction = strtoupper($criteria->sortDirection());

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException(
                'Unsupported booking report sort direction.'
            );
        }

        return self::DETAIL_SORT_COLUMNS[$sortBy] . ' ' . $direction;
    }
}
