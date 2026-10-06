<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

class UserRepository extends BaseRepository
{
    protected string $table = 'users';

    /**
     * Find a user by primary key.
     */
    public function findById(int $id): ?User
    {
        $sql = <<<'SQL'
            SELECT
                id,
                username,
                email,
                password_hash,
                full_name,
                phone,
                is_active,
                created_at,
                updated_at
            FROM users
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
            ? $this->mapToUser($row)
            : null;
    }

    /**
     * Find a user by email address.
     */
    public function findByEmail(string $email): ?User
    {
        $sql = <<<'SQL'
            SELECT
                id,
                username,
                email,
                password_hash,
                full_name,
                phone,
                is_active,
                created_at,
                updated_at
            FROM users
            WHERE email = :email
            LIMIT 1
        SQL;

        $row = $this->fetchOne(
            $sql,
            [
                'email' => $email,
            ]
        );

        return $row !== null
            ? $this->mapToUser($row)
            : null;
    }

    /**
     * Map a database row to a User entity.
     *
     * @param array<string, mixed> $row
     */
    private function mapToUser(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            fullName: (string) $row['full_name'],
            phone: $row['phone'] !== null
                ? (string) $row['phone']
                : null,
            isActive: (bool) $row['is_active'],
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at']
        );
    }
}