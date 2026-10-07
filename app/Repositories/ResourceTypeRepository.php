<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Database;
use App\Models\ResourceType;
use App\Support\SearchCriteria;
use App\Support\SearchCriteriaBuilder;
use PDO;
use RuntimeException;

final class ResourceTypeRepository implements ResourceTypeRepositoryInterface
{
    private PDO $db;

    private string $table = 'resource_types';

    private SearchCriteriaBuilder $criteriaBuilder;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();

        $this->criteriaBuilder = new SearchCriteriaBuilder(
            [
                'id' => 'id',
                'name' => 'name',
                'requires_approval' => 'requires_approval',
                'is_active' => 'is_active',
                'created_at' => 'created_at',
                'updated_at' => 'updated_at',
            ],
            [
                'name',
                'description',
            ]
        );
    }

    /**
     * @param int $id
     */
    public function findById(int $id): ?ResourceType
    {
        $sql = sprintf(
            'SELECT id, name, description, requires_approval, is_active, created_at, updated_at
             FROM %s
             WHERE id = :id
             LIMIT 1',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $row = $statement->fetch();

        return $row !== false
            ? $this->hydrate($row)
            : null;
    }

    /**
     * @param string $name
     */
    public function findByName(string $name): ?ResourceType
    {
        $sql = sprintf(
            'SELECT id, name, description, requires_approval, is_active, created_at, updated_at
             FROM %s
             WHERE name = :name
             LIMIT 1',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'name' => $name,
        ]);

        $row = $statement->fetch();

        return $row !== false
            ? $this->hydrate($row)
            : null;
    }

    /**
     * @param SearchCriteria $criteria
     * @return array{
     *     items: ResourceType[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array
    {
        $filterMap = [
            'id' => 'id',
            'requires_approval' => 'requires_approval',
            'is_active' => 'is_active',
        ];

        $filterResult = $this->criteriaBuilder->buildFilters(
            $criteria->filters(),
            $filterMap
        );

        $searchResult = $this->criteriaBuilder->buildSearch(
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

        $whereClause = $conditions !== []
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        $parameters = array_merge(
            $filterResult['parameters'],
            $searchResult['parameters']
        );

        $countSql = sprintf(
            'SELECT COUNT(*)
             FROM %s%s',
            $this->quoteIdentifier($this->table),
            $whereClause
        );

        $countStatement = $this->db->prepare($countSql);

        $this->bindSearchParameters(
            $countStatement,
            $parameters
        );

        $countStatement->execute();

        $total = (int) $countStatement->fetchColumn();

        $sql = sprintf(
            'SELECT id, name, description, requires_approval, is_active, created_at, updated_at
             FROM %s%s',
            $this->quoteIdentifier($this->table),
            $whereClause
        );

        $sortClause = $this->criteriaBuilder->buildSort($criteria);

        if ($sortClause !== '') {
            $sql .= ' ' . $sortClause;
        } else {
            $sql .= ' ORDER BY id ASC';
        }

        $paginationClause = $this->criteriaBuilder->buildPagination(
            $criteria
        );

        if ($paginationClause !== '') {
            $sql .= ' ' . $paginationClause;
        }

        $statement = $this->db->prepare($sql);

        $this->bindSearchParameters(
            $statement,
            $parameters
        );

        $statement->execute();

        $items = array_map(
            fn (array $row): ResourceType => $this->hydrate($row),
            $statement->fetchAll()
        );

        return [
            'items' => $items,
            'total' => $total,
            'limit' => $criteria->limit(),
            'offset' => $criteria->offset(),
        ];
    }

    /**
     * @param int $page
     * @param int $perPage
     * @return array{
     *     items: ResourceType[],
     *     total: int,
     *     page: int,
     *     per_page: int,
     *     total_pages: int
     * }
     */
    public function paginate(int $page, int $perPage): array
    {
        if ($page < 1) {
            throw new RuntimeException(
                'Page must be greater than zero.'
            );
        }

        if ($perPage < 1) {
            throw new RuntimeException(
                'Per-page value must be greater than zero.'
            );
        }

        $criteria = new SearchCriteria(
            limit: $perPage,
            offset: ($page - 1) * $perPage
        );

        $result = $this->search($criteria);

        $total = $result['total'];

        return [
            'items' => $result['items'],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $total === 0
                ? 0
                : (int) ceil($total / $perPage),
        ];
    }

    /**
     * @param bool $activeOnly
     * @return ResourceType[]
     */
    public function findAll(bool $activeOnly = false): array
    {
        $criteria = new SearchCriteria(
            filters: $activeOnly
                ? ['is_active' => true]
                : []
        );

        return $this->search($criteria)['items'];
    }

    /**
     * @param int $id
     */
    public function exists(int $id): bool
    {
        $sql = sprintf(
            'SELECT 1
             FROM %s
             WHERE id = :id
             LIMIT 1',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @param string $name
     * @param int|null $excludeId
     */
    public function existsByName(
        string $name,
        ?int $excludeId = null
    ): bool {
        $sql = sprintf(
            'SELECT 1
             FROM %s
             WHERE name = :name',
            $this->quoteIdentifier($this->table)
        );

        $parameters = [
            'name' => $name,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';

            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @param ResourceType $resourceType
     */
    public function create(ResourceType $resourceType): ResourceType
    {
        $sql = sprintf(
            'INSERT INTO %s (
                name,
                description,
                requires_approval,
                is_active
             )
             VALUES (
                :name,
                :description,
                :requires_approval,
                :is_active
             )
             RETURNING id, name, description, requires_approval, is_active, created_at, updated_at',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':name',
            $resourceType->getName(),
            PDO::PARAM_STR
        );

        $this->bindNullableString(
            $statement,
            ':description',
            $resourceType->getDescription()
        );

        $statement->bindValue(
            ':requires_approval',
            $resourceType->requiresApproval(),
            PDO::PARAM_BOOL
        );

        $statement->bindValue(
            ':is_active',
            $resourceType->isActive(),
            PDO::PARAM_BOOL
        );

        $statement->execute();

        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException(
                'Resource type creation failed.'
            );
        }

        return $this->hydrate($row);
    }

    /**
     * @param ResourceType $resourceType
     */
    public function save(ResourceType $resourceType): ResourceType
    {
        $id = $resourceType->getId();

        if ($id === null) {
            throw new RuntimeException(
                'Resource type ID is required for update.'
            );
        }

        $sql = sprintf(
            'UPDATE %s
             SET
                name = :name,
                description = :description,
                requires_approval = :requires_approval,
                is_active = :is_active,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING id, name, description, requires_approval, is_active, created_at, updated_at',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':name',
            $resourceType->getName(),
            PDO::PARAM_STR
        );

        $this->bindNullableString(
            $statement,
            ':description',
            $resourceType->getDescription()
        );

        $statement->bindValue(
            ':requires_approval',
            $resourceType->requiresApproval(),
            PDO::PARAM_BOOL
        );

        $statement->bindValue(
            ':is_active',
            $resourceType->isActive(),
            PDO::PARAM_BOOL
        );

        $statement->execute();

        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException(
                'Resource type update failed.'
            );
        }

        return $this->hydrate($row);
    }

    /**
     * @param int $id
     */
    public function deactivate(int $id): bool
    {
        return $this->setActiveState($id, false);
    }

    /**
     * @param int $id
     */
    public function activate(int $id): bool
    {
        return $this->setActiveState($id, true);
    }

    /**
     * @param int $id
     * @param bool $isActive
     */
    private function setActiveState(
        int $id,
        bool $isActive
    ): bool {
        $sql = sprintf(
            'UPDATE %s
             SET
                is_active = :is_active,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':is_active',
            $isActive,
            PDO::PARAM_BOOL
        );

        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * Bind search/filter parameters with PostgreSQL-compatible types.
     *
     * @param \PDOStatement $statement Prepared statement.
     * @param array<string, mixed> $parameters Query parameters.
     */
    private function bindSearchParameters(
        \PDOStatement $statement,
        array $parameters
    ): void {
        foreach ($parameters as $name => $value) {
            $parameter = ':' . $name;

            if (is_bool($value)) {
                $statement->bindValue(
                    $parameter,
                    $value,
                    PDO::PARAM_BOOL
                );

                continue;
            }

            if (is_int($value)) {
                $statement->bindValue(
                    $parameter,
                    $value,
                    PDO::PARAM_INT
                );

                continue;
            }

            $statement->bindValue(
                $parameter,
                $value,
                PDO::PARAM_STR
            );
        }
    }

    /**
     * Bind a nullable string value.
     *
     * @param \PDOStatement $statement Prepared statement.
     * @param string $parameter Parameter name.
     * @param string|null $value Parameter value.
     */
    private function bindNullableString(
        \PDOStatement $statement,
        string $parameter,
        ?string $value
    ): void {
        if ($value === null) {
            $statement->bindValue(
                $parameter,
                null,
                PDO::PARAM_NULL
            );

            return;
        }

        $statement->bindValue(
            $parameter,
            $value,
            PDO::PARAM_STR
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ResourceType
    {
        return new ResourceType(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: $row['description'] !== null
                ? (string) $row['description']
                : null,
            requiresApproval: (bool) $row['requires_approval'],
            isActive: (bool) $row['is_active'],
            createdAt: $row['created_at'] !== null
                ? (string) $row['created_at']
                : null,
            updatedAt: $row['updated_at'] !== null
                ? (string) $row['updated_at']
                : null,
        );
    }

    /**
     * @param string $identifier
     */
    private function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new RuntimeException(
                sprintf(
                    'Invalid SQL identifier: %s',
                    $identifier
                )
            );
        }

        return '"' . $identifier . '"';
    }
}