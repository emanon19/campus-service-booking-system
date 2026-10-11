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

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{
     *     total_bookings: int,
     *     by_status: array<string, int>
     * }
     */
    public function getBookingSummary(
        ReportSearchCriteria $criteria
    ): array {
        [$where, $parameters] = $this->buildBookingFilters($criteria);

        $sql = 'SELECT b.status, COUNT(*) AS booking_count
                FROM bookings b
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                INNER JOIN resources r ON r.id = b.resource_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY b.status';

        $byStatus = array_fill_keys(self::BOOKING_STATUSES, 0);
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
                INNER JOIN users u ON u.id = b.user_id
                INNER JOIN resources r ON r.id = b.resource_id
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY '
            . $this->buildBookingOrderBy($criteria)
            . ', b.id DESC
            LIMIT :report_limit OFFSET :report_offset';

        $parameters['report_limit'] = $criteria->limit();
        $parameters['report_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return int
     */
    public function countBookingDetails(
        ReportSearchCriteria $criteria
    ): int {
        [$where, $parameters] = $this->buildBookingFilters($criteria);

        $sql = 'SELECT COUNT(*)
                FROM bookings b
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                INNER JOIN resources r ON r.id = b.resource_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    /**
     * Return resource utilization totals and counts grouped by type,
     * location, and resource status.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{
     *     total_resources: int,
     *     resources_with_bookings: int,
     *     resources_without_bookings: int,
     *     occupied_slots: int,
     *     by_type: array<int, array<string, mixed>>,
     *     by_location: array<int, array<string, mixed>>,
     *     by_status: array<int, array<string, mixed>>
     * }
     */
    public function getResourceUtilizationSummary(
        ReportSearchCriteria $criteria
    ): array {
        [$resourceWhere, $resourceParameters] =
            $this->buildResourceFilters($criteria);

        [$bookingConditions, $bookingParameters] =
            $this->buildResourceBookingConditions($criteria);

        $sql = 'SELECT
                    COUNT(*) AS total_resources,
                    COUNT(*) FILTER (
                        WHERE COALESCE(bs.booking_count, 0) > 0
                    ) AS resources_with_bookings,
                    COUNT(*) FILTER (
                        WHERE COALESCE(bs.booking_count, 0) = 0
                    ) AS resources_without_bookings,
                    COALESCE(SUM(bs.occupied_slots), 0) AS occupied_slots
                FROM resources r
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id
                LEFT JOIN LATERAL (
                    SELECT
                        COUNT(*) AS booking_count,
                        COUNT(DISTINCT b.time_slot_id) FILTER (
                            WHERE b.status IN (\'pending\', \'approved\')
                        ) AS occupied_slots
                    FROM bookings b
                    INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                    WHERE b.resource_id = r.id';

        if ($bookingConditions !== []) {
            $sql .= ' AND ' . implode(' AND ', $bookingConditions);
        }

        $sql .= ') bs ON TRUE';

        if ($resourceWhere !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $resourceWhere);
        }

        $row = $this->fetchOne(
            $sql,
            array_merge($bookingParameters, $resourceParameters)
        ) ?? [];

        return [
            'total_resources' => (int) ($row['total_resources'] ?? 0),
            'resources_with_bookings' =>
                (int) ($row['resources_with_bookings'] ?? 0),
            'resources_without_bookings' =>
                (int) ($row['resources_without_bookings'] ?? 0),
            'occupied_slots' => (int) ($row['occupied_slots'] ?? 0),
            'by_type' => $this->fetchResourceGroupCounts(
                'rt.name',
                'resource_type_name',
                $criteria
            ),
            'by_location' => $this->fetchResourceGroupCounts(
                'l.name',
                'location_name',
                $criteria
            ),
            'by_status' => $this->fetchResourceGroupCounts(
                'r.status',
                'resource_status',
                $criteria
            ),
        ];
    }

    /**
     * Return paginated resource utilization details, including resources
     * that have no matching bookings.
     *
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array<int, array<string, mixed>>
     */
    public function getResourceUtilizationDetails(
        ReportSearchCriteria $criteria
    ): array {
        [$resourceWhere, $resourceParameters] =
            $this->buildResourceFilters($criteria);

        [$bookingConditions, $bookingParameters] =
            $this->buildResourceBookingConditions($criteria);

        $sql = 'SELECT
                    r.id AS resource_id,
                    r.name AS resource_name,
                    r.code AS resource_code,
                    r.status AS resource_status,
                    r.is_active,
                    r.capacity,
                    rt.id AS resource_type_id,
                    rt.name AS resource_type_name,
                    l.id AS location_id,
                    l.name AS location_name,
                    COALESCE(bs.booking_count, 0) AS booking_count,
                    COALESCE(bs.approved_booking_count, 0)
                        AS approved_booking_count,
                    COALESCE(bs.occupied_slots, 0) AS occupied_slots
                FROM resources r
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id
                LEFT JOIN LATERAL (
                    SELECT
                        COUNT(*) AS booking_count,
                        COUNT(*) FILTER (
                            WHERE b.status = \'approved\'
                        ) AS approved_booking_count,
                        COUNT(DISTINCT b.time_slot_id) FILTER (
                            WHERE b.status IN (\'pending\', \'approved\')
                        ) AS occupied_slots
                    FROM bookings b
                    INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                    WHERE b.resource_id = r.id';

        if ($bookingConditions !== []) {
            $sql .= ' AND ' . implode(' AND ', $bookingConditions);
        }

        $sql .= ') bs ON TRUE';

        if ($resourceWhere !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $resourceWhere);
        }

        $sql .= ' ORDER BY '
            . $this->buildResourceOrderBy($criteria)
            . ', r.id ASC
            LIMIT :report_limit OFFSET :report_offset';

        $parameters = array_merge(
            $bookingParameters,
            $resourceParameters
        );

        $parameters['report_limit'] = $criteria->limit();
        $parameters['report_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return int
     */
    public function countResourceUtilizationDetails(
        ReportSearchCriteria $criteria
    ): int {
        [$where, $parameters] = $this->buildResourceFilters($criteria);

        $sql = 'SELECT COUNT(*)
                FROM resources r
                INNER JOIN resource_types rt ON rt.id = r.resource_type_id
                INNER JOIN locations l ON l.id = r.location_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    /**
     * @param string $groupExpression Allowed SQL grouping expression.
     * @param string $alias Result column alias.
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array<int, array<string, mixed>>
     */
    private function fetchResourceGroupCounts(
        string $groupExpression,
        string $alias,
        ReportSearchCriteria $criteria
    ): array {
        $allowedGroups = [
            'rt.name' => 'resource_type_name',
            'l.name' => 'location_name',
            'r.status' => 'resource_status',
        ];

        if (($allowedGroups[$groupExpression] ?? null) !== $alias) {
            throw new InvalidArgumentException(
                'Unsupported resource report grouping.'
            );
        }

        [$where, $parameters] = $this->buildResourceFilters($criteria);

        $sql = sprintf(
            'SELECT %s AS "%s", COUNT(*) AS resource_count
             FROM resources r
             INNER JOIN resource_types rt ON rt.id = r.resource_type_id
             INNER JOIN locations l ON l.id = r.location_id',
            $groupExpression,
            $alias
        );

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= sprintf(
            ' GROUP BY %s ORDER BY %s ASC',
            $groupExpression,
            $groupExpression
        );

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function buildResourceFilters(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $criteria->filters();
        $where = [];
        $parameters = [];

        if (!$criteria->includeInactive()) {
            $where[] = 'r.is_active = TRUE';
        }

        $definitions = [
            'resource_id' => ['r.id', $filters['resource_id'] ?? null],
            'resource_type_id' => [
                'r.resource_type_id',
                $filters['resource_type_id'] ?? null,
            ],
            'location_id' => ['r.location_id', $filters['location_id'] ?? null],
        ];

        foreach ($definitions as $filter => [$column, $value]) {
            if ($value === null) {
                continue;
            }

            $parameter = 'resource_filter_' . $filter;
            $where[] = $column . ' = :' . $parameter;
            $parameters[$parameter] = $value;
        }

        if (($filters['supervisor_id'] ?? null) !== null) {
            $where[] = 'EXISTS (
                SELECT 1
                FROM resource_supervisors rs
                WHERE rs.resource_id = r.id
                  AND rs.supervisor_id = :resource_supervisor_id
            )';

            $parameters['resource_supervisor_id'] =
                $filters['supervisor_id'];
        }

        return [$where, $parameters];
    }

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function buildResourceBookingConditions(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $criteria->filters();
        $where = [];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $where[] = 'ts.slot_date >= :resource_start_date';
            $parameters['resource_start_date'] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $where[] = 'ts.slot_date <= :resource_end_date';
            $parameters['resource_end_date'] = $criteria->endDate();
        }

        if ($criteria->status() !== null) {
            $where[] = 'b.status = :resource_booking_status';
            $parameters['resource_booking_status'] = $criteria->status();
        }

        if (($filters['user_id'] ?? null) !== null) {
            $where[] = 'b.user_id = :resource_user_id';
            $parameters['resource_user_id'] = $filters['user_id'];
        }

        return [$where, $parameters];
    }

    /**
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

        $definitions = [
            'status' => ['b.status', $criteria->status()],
            'resource_id' => ['b.resource_id', $filters['resource_id'] ?? null],
            'resource_type_id' => [
                'r.resource_type_id',
                $filters['resource_type_id'] ?? null,
            ],
            'location_id' => ['r.location_id', $filters['location_id'] ?? null],
            'user_id' => ['b.user_id', $filters['user_id'] ?? null],
        ];

        foreach ($definitions as $filter => [$column, $value]) {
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
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return string
     */
    private function buildBookingOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        $sortBy = $criteria->sortBy() ?? 'slot_date';

        if (!isset(self::BOOKING_SORT_COLUMNS[$sortBy])) {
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

        return self::BOOKING_SORT_COLUMNS[$sortBy] . ' ' . $direction;
    }

    /**
     * @param ReportSearchCriteria $criteria Validated report filters.
     * @return string
     */
    private function buildResourceOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        $sortBy = $criteria->sortBy() ?? 'resource_name';

        if (!isset(self::RESOURCE_SORT_COLUMNS[$sortBy])) {
            throw new InvalidArgumentException(
                sprintf(
                    'Unsupported resource report sort column: %s',
                    $sortBy
                )
            );
        }

        $direction = strtoupper($criteria->sortDirection());

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException(
                'Unsupported resource report sort direction.'
            );
        }

        return self::RESOURCE_SORT_COLUMNS[$sortBy] . ' ' . $direction;
    }
}