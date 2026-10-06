<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Database;
use App\Models\ResourceType;
use PDO;
use RuntimeException;

final class ResourceTypeRepository implements ResourceTypeRepositoryInterface
{
    private PDO $db;

    private string $table = 'resource_types';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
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
            throw new RuntimeException('Page must be greater than zero.');
        }

        if ($perPage < 1) {
            throw new RuntimeException('Per-page value must be greater than zero.');
        }

        $countSql = sprintf(
            'SELECT COUNT(*)
             FROM %s',
            $this->quoteIdentifier($this->table)
        );

        $countStatement = $this->db->prepare($countSql);
        $countStatement->execute();

        $total = (int) $countStatement->fetchColumn();

        $totalPages = $total === 0
            ? 0
            : (int) ceil($total / $perPage);

        $offset = ($page - 1) * $perPage;

        $sql = sprintf(
            'SELECT id, name, description, requires_approval, is_active, created_at, updated_at
             FROM %s
             ORDER BY id ASC
             LIMIT :limit OFFSET :offset',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);
        $statement->bindValue('limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();

        return [
            'items' => array_map(
                fn (array $row): ResourceType => $this->hydrate($row),
                $rows
            ),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param bool $activeOnly
     * @return ResourceType[]
     */
    public function findAll(bool $activeOnly = false): array
    {
        $sql = sprintf(
            'SELECT id, name, description, requires_approval, is_active, created_at, updated_at
             FROM %s',
            $this->quoteIdentifier($this->table)
        );

        if ($activeOnly) {
            $sql .= ' WHERE is_active = TRUE';
        }

        $sql .= ' ORDER BY id ASC';

        $statement = $this->db->prepare($sql);
        $statement->execute();

        return array_map(
            fn (array $row): ResourceType => $this->hydrate($row),
            $statement->fetchAll()
        );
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
        $statement->execute([
            'name' => $resourceType->getName(),
            'description' => $resourceType->getDescription(),
            'requires_approval' => $resourceType->requiresApproval(),
            'is_active' => $resourceType->isActive(),
        ]);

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
        $statement->execute([
            'id' => $id,
            'name' => $resourceType->getName(),
            'description' => $resourceType->getDescription(),
            'requires_approval' => $resourceType->requiresApproval(),
            'is_active' => $resourceType->isActive(),
        ]);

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
        $statement->execute([
            'id' => $id,
            'is_active' => $isActive,
        ]);

        return $statement->rowCount() > 0;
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