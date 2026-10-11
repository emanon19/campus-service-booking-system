<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Resource;
use App\Support\SearchCriteria;
use App\Support\SearchCriteriaBuilder;
use InvalidArgumentException;
use RuntimeException;

final class ResourceRepository extends BaseRepository implements ResourceRepositoryInterface
{
    protected string $table = 'resources';

    /**
     * @param int $id
     * @return Resource|null
     */
    public function findById(int $id): ?Resource
    {
        $row = $this->fetchOne(
            sprintf(
                'SELECT * FROM %s WHERE %s = :id LIMIT 1',
                $this->quoteIdentifier($this->table),
                $this->quoteIdentifier($this->primaryKey)
            ),
            ['id' => $id]
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * @param string $code
     * @return Resource|null
     */
    public function findByCode(string $code): ?Resource
    {
        $row = $this->fetchOne(
            sprintf(
                'SELECT * FROM %s WHERE "code" = :code LIMIT 1',
                $this->quoteIdentifier($this->table)
            ),
            ['code' => $code]
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * @param int $resourceTypeId
     * @return bool
     */
    public function existsByResourceTypeId(int $resourceTypeId): bool
    {
        return $this->existsByColumn(
            'resource_type_id',
            $resourceTypeId
        );
    }

    /**
     * @param int $locationId
     * @return bool
     */
    public function existsByLocationId(int $locationId): bool
    {
        return $this->existsByColumn(
            'location_id',
            $locationId
        );
    }

    /**
     * Determine whether a resource has bookings or supervisor assignments.
     *
     * @param int $resourceId Resource ID.
     * @return bool True when the resource is referenced.
     */
    public function hasReferences(int $resourceId): bool
    {
        $result = $this->fetchColumn(
            'SELECT EXISTS (
                SELECT 1
                FROM bookings
                WHERE resource_id = :booking_resource_id
            )
            OR EXISTS (
                SELECT 1
                FROM resource_supervisors
                WHERE resource_id = :supervisor_resource_id
            )',
            [
                'booking_resource_id' => $resourceId,
                'supervisor_resource_id' => $resourceId,
            ]
        );

        return in_array(
            $result,
            [true, 1, '1', 't', 'true'],
            true
        );
    }

    /**
     * Search resources using filters, search, sorting and pagination.
     *
     * @param SearchCriteria $criteria Search criteria.
     * @return array{
     *     items: Resource[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array
    {
        $criteriaBuilder = new SearchCriteriaBuilder(
            [
                'name' => '"name"',
                'code' => '"code"',
                'status' => '"status"',
                'created_at' => '"created_at"',
                'updated_at' => '"updated_at"',
            ],
            [
                '"name"',
                '"code"',
            ]
        );

        $filterResult = $criteriaBuilder->buildFilters(
            $criteria->filters(),
            [
                'resource_type_id' => '"resource_type_id"',
                'location_id' => '"location_id"',
                'status' => '"status"',
                'is_active' => '"is_active"',
            ]
        );

        $searchResult = $criteriaBuilder->buildSearch(
            $criteria->search()
        );

        $conditions = [];

        if ($filterResult['sql'] !== '') {
            $conditions[] = substr(
                $filterResult['sql'],
                strlen('WHERE ')
            );
        }

        if ($searchResult['sql'] !== '') {
            $conditions[] = $searchResult['sql'];
        }

        $whereSql = $conditions !== []
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $parameters = array_merge(
            $filterResult['parameters'],
            $searchResult['parameters']
        );

        $table = $this->quoteIdentifier($this->table);

        $total = (int) $this->fetchColumn(
            sprintf(
                'SELECT COUNT(*)
                 FROM %s
                 %s',
                $table,
                $whereSql
            ),
            $parameters
        );

        $sql = sprintf(
            'SELECT *
             FROM %s
             %s
             %s
             %s',
            $table,
            $whereSql,
            $criteriaBuilder->buildSort($criteria),
            $criteriaBuilder->buildPagination($criteria)
        );

        $rows = $this->fetchAll($sql, $parameters);

        return [
            'items' => array_map(
                fn (array $row): Resource => $this->hydrate($row),
                $rows
            ),
            'total' => $total,
            'limit' => $criteria->limit(),
            'offset' => $criteria->offset(),
        ];
    }

    /**
     * @param Resource $resource
     * @return Resource
     */
    public function create(Resource $resource): Resource
    {
        $id = $this->insertRecord([
            'resource_type_id' => $resource->getResourceTypeId(),
            'location_id' => $resource->getLocationId(),
            'name' => $resource->getName(),
            'code' => $resource->getCode(),
            'description' => $resource->getDescription(),
            'capacity' => $resource->getCapacity(),
            'status' => $resource->getStatus(),
            'is_active' => $resource->isActive(),
        ]);

        if (!is_int($id) && !ctype_digit((string) $id)) {
            throw new RuntimeException('Failed to create resource.');
        }

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new RuntimeException(
                'Resource was created but could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * @param Resource $resource
     * @return Resource
     */
    public function update(Resource $resource): Resource
    {
        $id = $resource->getId();

        if ($id === null) {
            throw new InvalidArgumentException(
                'Cannot update a resource without an ID.'
            );
        }

        $affectedRows = $this->updateRecord($id, [
            'resource_type_id' => $resource->getResourceTypeId(),
            'location_id' => $resource->getLocationId(),
            'name' => $resource->getName(),
            'code' => $resource->getCode(),
            'description' => $resource->getDescription(),
            'capacity' => $resource->getCapacity(),
            'status' => $resource->getStatus(),
            'is_active' => $resource->isActive(),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($affectedRows === 0 && !$this->recordExists($id)) {
            throw new RuntimeException(
                sprintf('Resource with ID %d was not found.', $id)
            );
        }

        $updated = $this->findById($id);

        if ($updated === null) {
            throw new RuntimeException(
                'Resource could not be retrieved after update.'
            );
        }

        return $updated;
    }

    /**
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->deleteRecord($id) > 0;
    }

    /**
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->recordExists($id);
    }

    /**
     * @return Resource[]
     */
    public function findActive(): array
    {
        $rows = $this->fetchAll(
            sprintf(
                'SELECT *
                 FROM %s
                 WHERE "is_active" = TRUE
                 ORDER BY "name" ASC, "id" ASC',
                $this->quoteIdentifier($this->table)
            )
        );

        return array_map(
            fn (array $row): Resource => $this->hydrate($row),
            $rows
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return Resource
     */
    private function hydrate(array $row): Resource
    {
        return new Resource(
            isset($row['id']) ? (int) $row['id'] : null,
            (int) $row['resource_type_id'],
            (int) $row['location_id'],
            (string) $row['name'],
            (string) $row['code'],
            $row['description'] !== null
                ? (string) $row['description']
                : null,
            $row['capacity'] !== null
                ? (int) $row['capacity']
                : null,
            (string) $row['status'],
            (bool) $row['is_active'],
            $row['created_at'] !== null
                ? (string) $row['created_at']
                : null,
            $row['updated_at'] !== null
                ? (string) $row['updated_at']
                : null
        );
    }

    /**
     * Check whether a supervisor is assigned to a resource.
     *
     * @param int $resourceId Resource ID.
     * @param int $supervisorId Supervisor user ID.
     * @return bool True when the assignment exists.
     */
    public function isSupervisorAssigned(
        int $resourceId,
        int $supervisorId
    ): bool {
        $result = $this->fetchColumn(
            'SELECT EXISTS (
                SELECT 1
                FROM resource_supervisors
                WHERE resource_id = :resource_id
                AND supervisor_id = :supervisor_id
            )',
            [
                'resource_id' => $resourceId,
                'supervisor_id' => $supervisorId,
            ]
        );

        return in_array(
            $result,
            [true, 1, '1', 't', 'true'],
            true
        );
    }

    /**
     * Check whether a record references the supplied foreign-key value.
     *
     * @param string $column Allowed resource column name.
     * @param int $value Foreign-key value.
     * @return bool
     */
    private function existsByColumn(string $column, int $value): bool
    {
        $allowedColumns = ['resource_type_id', 'location_id'];

        if (!in_array($column, $allowedColumns, true)) {
            throw new InvalidArgumentException(
                'Unsupported resource reference column.'
            );
        }

        $result = $this->fetchColumn(
            sprintf(
                'SELECT EXISTS (
                    SELECT 1
                    FROM %s
                    WHERE %s = :value
                )',
                $this->quoteIdentifier($this->table),
                $this->quoteIdentifier($column)
            ),
            ['value' => $value]
        );

        return in_array(
            $result,
            [true, 1, '1', 't', 'true'],
            true
        );
    }
}