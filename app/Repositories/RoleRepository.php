<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class RoleRepository extends BaseRepository
{
    protected string $table = 'roles';

    /**
     * Get all roles assigned to a user.
     *
     * @return array<int, string>
     */
    public function getRolesByUserId(int $userId): array
    {
        $sql = <<<'SQL'
            SELECT r.name
            FROM roles r
            INNER JOIN user_roles ur
                ON ur.role_id = r.id
            WHERE ur.user_id = :user_id
            ORDER BY r.name
        SQL;

        return $this->execute(
            $sql,
            ['user_id' => $userId]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function userHasRole(
        int $userId,
        string $role
    ): bool {
        $sql = <<<'SQL'
            SELECT EXISTS (
                SELECT 1
                FROM roles r
                INNER JOIN user_roles ur
                    ON ur.role_id = r.id
                WHERE ur.user_id = :user_id
                  AND r.name = :role
            )
        SQL;

        return (bool) $this->execute(
            $sql,
            [
                'user_id' => $userId,
                'role' => $role,
            ]
        )->fetchColumn();
    }

    /**
     * @param array<int, string> $roles
     */
    public function userHasAnyRole(
        int $userId,
        array $roles
    ): bool {
        if ($roles === []) {
            return false;
        }

        $placeholders = [];

        $parameters = [
            'user_id' => $userId,
        ];

        foreach ($roles as $index => $role) {
            $parameter = 'role_' . $index;

            $placeholders[] = ':' . $parameter;
            $parameters[$parameter] = $role;
        }

        $sql = sprintf(
            <<<'SQL'
                SELECT EXISTS (
                    SELECT 1
                    FROM roles r
                    INNER JOIN user_roles ur
                        ON ur.role_id = r.id
                    WHERE ur.user_id = :user_id
                      AND r.name IN (%s)
                )
            SQL,
            implode(', ', $placeholders)
        );

        return (bool) $this->execute(
            $sql,
            $parameters
        )->fetchColumn();
    }
}