<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\ReportSearchCriteria;

trait UserActivityReportQueries
{
    /**
     * Retrieve aggregate metrics for audit-log activity.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<string, mixed>
     */
    public function getUserActivitySummary(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildUserActivityFilters($criteria, 'uas');

        $row = $this->fetchOne(
            'SELECT
                COUNT(*)::int AS total_activities,
                COUNT(DISTINCT al.user_id)::int AS distinct_users,
                COUNT(DISTINCT al.action)::int AS distinct_actions
             FROM audit_logs al
             WHERE ' . $filters['where'],
            $filters['parameters']
        );

        return [
            'total_activities' => (int) ($row['total_activities'] ?? 0),
            'distinct_users' => (int) ($row['distinct_users'] ?? 0),
            'distinct_actions' => (int) ($row['distinct_actions'] ?? 0),
            'by_action' => $this->getUserActivityCountsByAction($criteria),
        ];
    }

    /**
     * Retrieve activity counts grouped by audit action.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getUserActivityCountsByAction(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildUserActivityFilters($criteria, 'uac');

        return $this->fetchAll(
            'SELECT
                al.action,
                COUNT(*)::int AS total_activities
             FROM audit_logs al
             WHERE ' . $filters['where'] . '
             GROUP BY al.action
             ORDER BY total_activities DESC, al.action ASC',
            $filters['parameters']
        );
    }

    /**
     * Retrieve paginated audit-log activity rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return array<int, array<string, mixed>>
     */
    public function getUserActivityDetails(
        ReportSearchCriteria $criteria
    ): array {
        $filters = $this->buildUserActivityFilters($criteria, 'uad');

        $sql = '
            SELECT
                al.id AS activity_id,
                al.user_id,
                COALESCE(u.full_name, \'Deleted user\') AS user_name,
                u.email AS user_email,
                al.action,
                al.entity_type,
                al.entity_id,
                al.old_data,
                al.new_data,
                al.ip_address::text AS ip_address,
                al.user_agent,
                al.created_at
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE ' . $filters['where'] . '
            ORDER BY ' . $this->buildUserActivityOrderBy($criteria) . '
            LIMIT :uad_limit OFFSET :uad_offset';

        $parameters = $filters['parameters'];
        $parameters['uad_limit'] = $criteria->limit();
        $parameters['uad_offset'] = $criteria->offset();

        return $this->fetchAll($sql, $parameters);
    }

    /**
     * Count matching audit-log activity rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return int
     */
    public function countUserActivityDetails(
        ReportSearchCriteria $criteria
    ): int {
        $filters = $this->buildUserActivityFilters($criteria, 'uacount');

        $row = $this->fetchOne(
            'SELECT COUNT(*)::int AS total
             FROM audit_logs al
             WHERE ' . $filters['where'],
            $filters['parameters']
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Build date and user filters for audit-log reports.
     *
     * The shared status filter is intentionally not applied because audit
     * events do not have a booking-status column.
     *
     * @param ReportSearchCriteria $criteria
     * @param string $prefix
     * @return array{where: string, parameters: array<string, mixed>}
     */
    private function buildUserActivityFilters(
        ReportSearchCriteria $criteria,
        string $prefix
    ): array {
        $filters = $criteria->filters();
        $conditions = ['1 = 1'];
        $parameters = [];

        if ($criteria->startDate() !== null) {
            $key = $prefix . '_start_date';
            $conditions[] = 'al.created_at >= CAST(:' . $key . ' AS date)';
            $parameters[$key] = $criteria->startDate();
        }

        if ($criteria->endDate() !== null) {
            $key = $prefix . '_end_date';
            $conditions[] = 'al.created_at < (CAST(:' . $key . ' AS date) + INTERVAL \'1 day\')';
            $parameters[$key] = $criteria->endDate();
        }

        $userId = $filters['user_id'] ?? null;

        if ($userId !== null && $userId !== '') {
            $key = $prefix . '_user_id';
            $conditions[] = 'al.user_id = :' . $key;
            $parameters[$key] = $userId;
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters,
        ];
    }

    /**
     * Resolve a safe ORDER BY clause for activity rows.
     *
     * @param ReportSearchCriteria $criteria
     * @return string
     */
    private function buildUserActivityOrderBy(
        ReportSearchCriteria $criteria
    ): string {
        $allowedColumns = [
            'activity_id' => 'al.id',
            'user_name' => 'u.full_name',
            'action' => 'al.action',
            'entity_type' => 'al.entity_type',
            'entity_id' => 'al.entity_id',
            'created_at' => 'al.created_at',
        ];

        $requestedSort = $criteria->sortBy();
        $column = $requestedSort !== null
            ? ($allowedColumns[$requestedSort] ?? 'al.created_at')
            : 'al.created_at';

        $direction = strtoupper($criteria->sortDirection()) === 'ASC'
            ? 'ASC'
            : 'DESC';

        return $column . ' ' . $direction . ', al.id DESC';
    }
}