<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Role;

final class RoleRepository extends BaseRepository
{
    protected string $table = 'roles';

    /**
     * Find a role by primary key.
     *
     * @param int $id
     * @return Role|null
     */
    public function findById(int $id): ?Role
    {
        $sql = <<<'SQL'
            SELECT
                id,
                name,
                description,
                created_at
            FROM roles
            WHERE id = :id
            LIMIT 1
        SQL;

        $row = $this->fetchOne(
            $sql,
            [
                'id' => $id,
            ]
        );

        return $row !== null
            ? $this->mapToRole($row)
            : null;
    }

    /**
     * Find a role by name.
     *
     * @param string $name
     * @return Role|null
     */
    public function findByName(string $name): ?Role
    {
        $sql = <<<'SQL'
            SELECT
                id,
                name,
                description,
                created_at
            FROM roles
            WHERE name = :name
            LIMIT 1
        SQL;

        $row = $this->fetchOne(
            $sql,
            [
                'name' => $name,
            ]
        );

        return $row !== null
            ? $this->mapToRole($row)
            : null;
    }

    /**
     * Find all roles assigned to a user.
     *
     * @param int $userId
     * @return array<int, Role>
     */
    public function findByUserId(int $userId): array
    {
        $sql = <<<'SQL'
            SELECT
                r.id,
                r.name,
                r.description,
                r.created_at
            FROM roles r
            INNER JOIN user_roles ur
                ON ur.role_id = r.id
            WHERE ur.user_id = :user_id
            ORDER BY r.id ASC
        SQL;

        $rows = $this->fetchAll(
            $sql,
            [
                'user_id' => $userId,
            ]
        );

        return array_map(
            fn (array $row): Role => $this->mapToRole($row),
            $rows
        );
    }

    /**
     * Map a database row to a Role entity.
     *
     * @param array<string, mixed> $row
     * @return Role
     */
    private function mapToRole(array $row): Role
    {
        return new Role(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: $row['description'] !== null
                ? (string) $row['description']
                : null,
            createdAt: (string) $row['created_at']
        );
    }
}