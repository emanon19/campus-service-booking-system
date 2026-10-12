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
     * @param int $id Role ID.
     * @return Role|null Matching role.
     */
    public function findById(int $id): ?Role
    {
        $sql = <<<'SQL'
            SELECT id, name, description, created_at
            FROM roles
            WHERE id = :id
            LIMIT 1
        SQL;

        $row = $this->fetchOne($sql, ['id' => $id]);

        return $row !== null ? $this->mapToRole($row) : null;
    }

    /**
     * Find a role by name.
     *
     * @param string $name Role name.
     * @return Role|null Matching role.
     */
    public function findByName(string $name): ?Role
    {
        $sql = <<<'SQL'
            SELECT id, name, description, created_at
            FROM roles
            WHERE name = :name
            LIMIT 1
        SQL;

        $row = $this->fetchOne($sql, ['name' => $name]);

        return $row !== null ? $this->mapToRole($row) : null;
    }

    /**
     * Retrieve all roles.
     *
     * @return array<int, Role> Roles ordered by ID.
     */
    public function findAll(): array
    {
        $sql = <<<'SQL'
            SELECT id, name, description, created_at
            FROM roles
            ORDER BY id ASC
        SQL;

        return array_map(
            fn (array $row): Role => $this->mapToRole($row),
            $this->fetchAll($sql)
        );
    }

    /**
     * Find all roles assigned to a user.
     *
     * @param int $userId User ID.
     * @return array<int, Role> Assigned roles.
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
            INNER JOIN user_roles ur ON ur.role_id = r.id
            WHERE ur.user_id = :user_id
            ORDER BY r.id ASC
        SQL;

        return array_map(
            fn (array $row): Role => $this->mapToRole($row),
            $this->fetchAll($sql, ['user_id' => $userId])
        );
    }

    /**
     * Map a database row to a Role entity.
     *
     * @param array<string, mixed> $row Database row.
     * @return Role Role entity.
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

    /**
     * Assign a role to a user.
     *
     * @param int $userId User ID.
     * @param int $roleId Role ID.
     */
    public function assignToUser(int $userId, int $roleId): void
    {
        $sql = <<<'SQL'
            INSERT INTO user_roles (user_id, role_id)
            VALUES (:user_id, :role_id)
            ON CONFLICT (user_id, role_id) DO NOTHING
        SQL;

        $this->execute($sql, [
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }
}