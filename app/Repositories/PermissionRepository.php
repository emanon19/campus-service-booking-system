<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Permission;

final class PermissionRepository extends BaseRepository
{
    protected string $table = 'permissions';

    /**
     * Find a permission by primary key.
     *
     * @param int $id
     * @return Permission|null
     */
    public function findById(int $id): ?Permission
    {
        $sql = <<<'SQL'
            SELECT
                id,
                name,
                description,
                created_at
            FROM permissions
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
            ? $this->mapToPermission($row)
            : null;
    }

    /**
     * Find a permission by name.
     *
     * @param string $name
     * @return Permission|null
     */
    public function findByName(string $name): ?Permission
    {
        $sql = <<<'SQL'
            SELECT
                id,
                name,
                description,
                created_at
            FROM permissions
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
            ? $this->mapToPermission($row)
            : null;
    }

    /**
     * Find all permissions assigned to a role.
     *
     * @param int $roleId
     * @return array<int, Permission>
     */
    public function findByRoleId(int $roleId): array
    {
        $sql = <<<'SQL'
            SELECT
                p.id,
                p.name,
                p.description,
                p.created_at
            FROM permissions p
            INNER JOIN role_permissions rp
                ON rp.permission_id = p.id
            WHERE rp.role_id = :role_id
            ORDER BY p.id ASC
        SQL;

        $rows = $this->fetchAll(
            $sql,
            [
                'role_id' => $roleId,
            ]
        );

        return array_map(
            fn (array $row): Permission => $this->mapToPermission($row),
            $rows
        );
    }

    /**
     * Find all permissions assigned to a user through their roles.
     *
     * @param int $userId
     * @return array<int, Permission>
     */
    public function findByUserId(int $userId): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT
                p.id,
                p.name,
                p.description,
                p.created_at
            FROM permissions p
            INNER JOIN role_permissions rp
                ON rp.permission_id = p.id
            INNER JOIN user_roles ur
                ON ur.role_id = rp.role_id
            WHERE ur.user_id = :user_id
            ORDER BY p.id ASC
        SQL;

        $rows = $this->fetchAll(
            $sql,
            [
                'user_id' => $userId,
            ]
        );

        return array_map(
            fn (array $row): Permission => $this->mapToPermission($row),
            $rows
        );
    }

    /**
     * Check whether a user has a permission.
     *
     * @param int $userId
     * @param string $permissionName
     * @return bool
     */
    public function userHasPermission(
        int $userId,
        string $permissionName
    ): bool {
        $sql = <<<'SQL'
            SELECT EXISTS (
                SELECT 1
                FROM permissions p
                INNER JOIN role_permissions rp
                    ON rp.permission_id = p.id
                INNER JOIN user_roles ur
                    ON ur.role_id = rp.role_id
                WHERE ur.user_id = :user_id
                  AND p.name = :permission_name
            )
        SQL;

        return (bool) $this->fetchColumn(
            $sql,
            [
                'user_id' => $userId,
                'permission_name' => $permissionName,
            ]
        );
    }

    /**
     * Map a database row to a Permission entity.
     *
     * @param array<string, mixed> $row
     * @return Permission
     */
    private function mapToPermission(array $row): Permission
    {
        return new Permission(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: $row['description'] !== null
                ? (string) $row['description']
                : null,
            createdAt: (string) $row['created_at']
        );
    }
}