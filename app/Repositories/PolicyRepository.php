<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Policy;
use App\Support\SearchCriteria;

final class PolicyRepository extends BaseRepository
{
    protected string $table = 'policies';

    /**
     * Create a policy.
     *
     * @param Policy $policy
     * @return Policy
     */
    public function create(Policy $policy): Policy
    {
        $id = $this->insertRecord([
            'policy_key' => $policy->getPolicyKey(),
            'policy_value' => $policy->getPolicyValue(),
            'description' => $policy->getDescription(),
            'is_active' => $policy->isActive(),
        ]);

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new \RuntimeException(
                'Created policy could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * Find a policy by primary key.
     *
     * @param int $id
     * @return Policy|null
     */
    public function findById(int $id): ?Policy
    {
        $sql = '
            SELECT
                id,
                policy_key,
                policy_value,
                description,
                is_active,
                created_at,
                updated_at
            FROM policies
            WHERE id = :id
            LIMIT 1
        ';

        $row = $this->fetchOne($sql, [
            'id' => $id,
        ]);

        return $row !== null
            ? Policy::fromArray($row)
            : null;
    }

    /**
     * Find a policy by its unique key.
     *
     * @param string $policyKey
     * @return Policy|null
     */
    public function findByKey(string $policyKey): ?Policy
    {
        $sql = '
            SELECT
                id,
                policy_key,
                policy_value,
                description,
                is_active,
                created_at,
                updated_at
            FROM policies
            WHERE policy_key = :policy_key
            LIMIT 1
        ';

        $row = $this->fetchOne($sql, [
            'policy_key' => $policyKey,
        ]);

        return $row !== null
            ? Policy::fromArray($row)
            : null;
    }

    /**
     * Find all policies using search criteria.
     *
     * Supported filters:
     * - policy_key
     * - policy_value
     * - is_active
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, Policy>
     */
    public function findAll(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        $where = [];
        $parameters = [];

        $this->applyFilters(
            $criteria,
            $where,
            $parameters
        );

        $sql = '
            SELECT
                id,
                policy_key,
                policy_value,
                description,
                is_active,
                created_at,
                updated_at
            FROM policies
        ';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= $this->buildOrderBy($criteria);

        if ($criteria->limit() !== null) {
            $sql .= ' LIMIT :limit';
            $parameters['limit'] = $criteria->limit();
        }

        if ($criteria->offset() !== null) {
            $sql .= ' OFFSET :offset';
            $parameters['offset'] = $criteria->offset();
        }

        $rows = $this->fetchAll(
            $sql,
            $parameters
        );

        return array_map(
            static fn (array $row): Policy =>
                Policy::fromArray($row),
            $rows
        );
    }

    /**
     * Find active policies.
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, Policy>
     */
    public function findActive(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        return $this->findAll(
            $criteria->withFilters([
                'is_active' => true,
            ])
        );
    }

    /**
     * Find an active policy by key.
     *
     * @param string $policyKey
     * @return Policy|null
     */
    public function findActiveByKey(string $policyKey): ?Policy
    {
        $policy = $this->findByKey($policyKey);

        if ($policy === null || !$policy->isActive()) {
            return null;
        }

        return $policy;
    }

    /**
     * Update a policy.
     *
     * @param Policy $policy
     * @return Policy
     */
    public function update(Policy $policy): Policy
    {
        $id = $policy->getId();

        if ($id === null) {
            throw new \RuntimeException(
                'Cannot update a policy without an ID.'
            );
        }

        $affectedRows = $this->updateRecord(
            $id,
            [
                'policy_key' => $policy->getPolicyKey(),
                'policy_value' => $policy->getPolicyValue(),
                'description' => $policy->getDescription(),
                'is_active' => $policy->isActive(),
                'updated_at' => date('Y-m-d H:i:sP'),
            ]
        );

        if ($affectedRows === 0 && !$this->recordExists($id)) {
            throw new \RuntimeException(
                'Policy does not exist.'
            );
        }

        $updated = $this->findById($id);

        if ($updated === null) {
            throw new \RuntimeException(
                'Updated policy could not be retrieved.'
            );
        }

        return $updated;
    }

    /**
     * Delete a policy by primary key.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->deleteRecord($id) > 0;
    }

    /**
     * Check whether a policy exists.
     *
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->recordExists($id);
    }

    /**
     * Apply supported search filters.
     *
     * @param SearchCriteria $criteria
     * @param array<int, string> $where
     * @param array<string, mixed> $parameters
     */
    private function applyFilters(
        SearchCriteria $criteria,
        array &$where,
        array &$parameters
    ): void {
        if ($criteria->hasFilter('policy_key')) {
            $where[] = 'policy_key = :policy_key';
            $parameters['policy_key'] = $criteria->filter('policy_key');
        }

        if ($criteria->hasFilter('policy_value')) {
            $where[] = 'policy_value = :policy_value';
            $parameters['policy_value'] = $criteria->filter('policy_value');
        }

        if ($criteria->hasFilter('is_active')) {
            $where[] = 'is_active = :is_active';
            $parameters['is_active'] = $criteria->filter('is_active');
        }
    }

    /**
     * Build the repository-owned whitelist for sorting.
     *
     * @param SearchCriteria $criteria
     * @return string
     */
    private function buildOrderBy(
        SearchCriteria $criteria
    ): string {
        $allowedSortColumns = [
            'id' => 'id',
            'policy_key' => 'policy_key',
            'policy_value' => 'policy_value',
            'is_active' => 'is_active',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];

        $sort = $criteria->sort();

        if ($sort === []) {
            return ' ORDER BY policy_key ASC, id ASC';
        }

        $parts = [];

        foreach ($sort as $column => $direction) {
            if (!isset($allowedSortColumns[$column])) {
                continue;
            }

            $parts[] = sprintf(
                '%s %s',
                $this->quoteIdentifier($allowedSortColumns[$column]),
                strtoupper($direction)
            );
        }

        if ($parts === []) {
            return ' ORDER BY policy_key ASC, id ASC';
        }

        if (!array_key_exists('id', $sort)) {
            $parts[] = '"id" ASC';
        }

        return ' ORDER BY ' . implode(', ', $parts);
    }
}