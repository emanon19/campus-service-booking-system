<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use App\Exceptions\ConflictException;
use PDOException;
use Throwable;

final class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    private const PUBLIC_COLUMNS = '
        id,
        username,
        email,
        full_name,
        phone,
        is_active,
        created_at,
        updated_at
    ';

    /**
     * Retrieve users with their assigned roles, pagination and optional filters.
     *
     * @param array<string, mixed> $filters Supported filters: search, is_active.
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function paginate(
        array $filters = [],
        int $page = 1,
        int $perPage = 20
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$where, $parameters] = $this->buildFilters($filters);

        $total = (int) $this->fetchColumn(
            'SELECT COUNT(*) FROM users' . $where,
            $parameters
        );

        $items = $this->fetchAll(
            'SELECT
                u.id,
                u.username,
                u.email,
                u.full_name,
                u.phone,
                u.is_active,
                u.created_at,
                u.updated_at,
                COALESCE(
                    (
                        SELECT json_agg(
                            json_build_object(
                                \'id\', r.id,
                                \'name\', r.name
                            )
                            ORDER BY r.name
                        )
                        FROM user_roles ur
                        INNER JOIN roles r ON r.id = ur.role_id
                        WHERE ur.user_id = u.id
                    ),
                    \'[]\'::json
                ) AS roles
            FROM users u'
                . $where .
            ' ORDER BY u.id ASC
            LIMIT :limit OFFSET :offset',
            [
                ...$parameters,
                'limit' => $perPage,
                'offset' => $offset,
            ]
        );

        return [
            'items' => array_map(
                function (array $user): array {
                    $user = $this->publicUser($user);
                    $user['roles'] = $this->decodeRoles($user['roles'] ?? null);

                    return $user;
                },
                $items
            ),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Decode PostgreSQL JSON role data into an array for the API response.
     *
     * @param mixed $roles Raw JSON returned by PostgreSQL.
     * @return array<int, array{id: int|string, name: string}>
     */
    private function decodeRoles(mixed $roles): array
    {
        if (is_array($roles)) {
            return $roles;
        }

        if (!is_string($roles) || trim($roles) === '') {
            return [];
        }

        try {
            $decoded = json_decode($roles, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Find a user by ID without selecting sensitive authentication fields.
     *
     * @param int $id User ID.
     * @return array<string, mixed>|null Public user data or null.
     */
    public function findPublicById(int $id): ?array
    {
        $user = $this->fetchOne(
            'SELECT ' . self::PUBLIC_COLUMNS . '
             FROM users
             WHERE id = :id',
            ['id' => $id]
        );

        return $user === null ? null : $this->publicUser($user);
    }

    /**
     * Check username uniqueness, optionally excluding one user.
     *
     * @param string $username Username to check.
     * @param int|null $excludeId User ID to exclude during updates.
     */
    public function usernameExists(
        string $username,
        ?int $excludeId = null
    ): bool {
        return $this->existsByUniqueField(
            'username',
            $username,
            $excludeId
        );
    }

    /**
     * Check email uniqueness, optionally excluding one user.
     *
     * @param string $email Email address to check.
     * @param int|null $excludeId User ID to exclude during updates.
     */
    public function emailExists(
        string $email,
        ?int $excludeId = null
    ): bool {
        return $this->existsByUniqueField(
            'email',
            $email,
            $excludeId
        );
    }

    /**
     * Create an account and return only public fields.
     *
     * The database's unique constraints remain authoritative if concurrent
     * requests attempt to create the same username or email.
     *
     * @param array<string, mixed> $data Validated user fields.
     * @return array<string, mixed> Created public user data.
     */
    public function create(array $data): array
    {
        try {
            $user = $this->fetchOne(
                'INSERT INTO users (
                    username,
                    email,
                    password_hash,
                    full_name,
                    phone,
                    is_active
                ) VALUES (
                    :username,
                    :email,
                    :password_hash,
                    :full_name,
                    :phone,
                    :is_active
                )
                RETURNING ' . self::PUBLIC_COLUMNS,
                [
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password_hash' => $data['password_hash'],
                    'full_name' => $data['full_name'],
                    'phone' => $data['phone'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                ]
            );

            if ($user === null) {
                throw new \RuntimeException(
                    'The database did not return the created user.'
                );
            }

            return $this->publicUser($user);
        } catch (PDOException $exception) {
            $this->throwIfUniqueViolation($exception);

            throw $exception;
        }
    }

    /**
     * Update editable profile fields without exposing password hashes.
     *
     * Password changes belong in the authentication/password workflow.
     *
     * @param int $id User ID.
     * @param array<string, mixed> $data Validated profile fields.
     * @return array<string, mixed>|null Updated public user data or null.
     */
    public function update(int $id, array $data): ?array
    {
        $allowedFields = [
            'username',
            'email',
            'full_name',
            'phone',
        ];

        $assignments = [];
        $parameters = ['id' => $id];

        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $assignments[] = $field . ' = :' . $field;
            $parameters[$field] = $data[$field];
        }

        if ($assignments === []) {
            return $this->findPublicById($id);
        }

        $assignments[] = 'updated_at = CURRENT_TIMESTAMP';

        try {
            $user = $this->fetchOne(
                'UPDATE users
                 SET ' . implode(', ', $assignments) . '
                 WHERE id = :id
                 RETURNING ' . self::PUBLIC_COLUMNS,
                $parameters
            );

            return $user === null ? null : $this->publicUser($user);
        } catch (PDOException $exception) {
            $this->throwIfUniqueViolation($exception);

            throw $exception;
        }
    }

    /**
     * Change account activation state.
     *
     * @param int $id User ID.
     * @param bool $isActive Desired account state.
     * @return array<string, mixed>|null Updated public user data or null.
     */
    public function setActive(int $id, bool $isActive): ?array
    {
        $user = $this->fetchOne(
            'UPDATE users
             SET is_active = :is_active,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING ' . self::PUBLIC_COLUMNS,
            [
                'id' => $id,
                'is_active' => $isActive,
            ]
        );

        return $user === null ? null : $this->publicUser($user);
    }

    /**
     * Build parameterized filters for user listing.
     *
     * @param array<string, mixed> $filters Requested filters.
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = [];
        $parameters = [];

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $conditions[] = '(
                username ILIKE :search
                OR email ILIKE :search
                OR full_name ILIKE :search
            )';
            $parameters['search'] = '%' . $search . '%';
        }

        if (array_key_exists('is_active', $filters)) {
            $active = $filters['is_active'];

            if (is_bool($active)) {
                $conditions[] = 'is_active = :is_active';
                $parameters['is_active'] = $active;
            } elseif ($active === 'true' || $active === '1' || $active === 1) {
                $conditions[] = 'is_active = :is_active';
                $parameters['is_active'] = true;
            } elseif ($active === 'false' || $active === '0' || $active === 0) {
                $conditions[] = 'is_active = :is_active';
                $parameters['is_active'] = false;
            }
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $parameters];
    }

    /**
     * Check a unique field while optionally excluding one account.
     *
     * @param string $field Whitelisted database column.
     * @param string $value Field value.
     * @param int|null $excludeId User ID to exclude.
     */
    private function existsByUniqueField(
        string $field,
        string $value,
        ?int $excludeId
    ): bool {
        if (!in_array($field, ['username', 'email'], true)) {
            throw new \InvalidArgumentException(
                'Unsupported user uniqueness field.'
            );
        }

        $sql = 'SELECT EXISTS (
            SELECT 1
            FROM users
            WHERE ' . $field . ' = :value';

        $parameters = ['value' => $value];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ')';

        $result = $this->fetchColumn($sql, $parameters);

        return in_array(
            $result,
            [true, 1, '1', 't', 'true'],
            true
        );
    }

    /**
     * Convert a database row into the public user representation.
     *
     * @param array<string, mixed> $user Database user row.
     * @return array<string, mixed> Sanitized user data.
     */
    private function publicUser(array $user): array
    {
        unset($user['password_hash'], $user['password']);

        return $user;
    }

    /**
     * Translate PostgreSQL unique-constraint violations into a conflict.
     */
    private function throwIfUniqueViolation(
        PDOException $exception
    ): void {
        if ($exception->getCode() !== '23505') {
            return;
        }

        throw new ConflictException(
            'The username or email address is already in use.',
            'USER_ALREADY_EXISTS'
        );
    }

    /**
     * Find a user by ID and hydrate the user model.
     *
     * This internal model lookup includes the password hash because the User
     * model currently requires it. Public listing and CRUD results continue
     * to exclude password hashes.
     *
     * @param int $id User ID.
     */
    public function findById(int $id): ?User
    {
        $row = $this->fetchOne(
            'SELECT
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
            WHERE id = :id',
            ['id' => $id]
        );

        if ($row === null) {
            return null;
        }

        return new User(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            fullName: (string) $row['full_name'],
            phone: $row['phone'] !== null ? (string) $row['phone'] : null,
            isActive: in_array(
                $row['is_active'],
                [true, 1, '1', 't', 'true'],
                true
            ),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * Find a user by email address and hydrate the user model.
     *
     * Includes the password hash for credential verification only.
     *
     * @param string $email User email address.
     * @return User|null Matching user or null when not found.
     */
    public function findByEmail(string $email): ?User
    {
        $row = $this->fetchOne(
            'SELECT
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
            WHERE LOWER(email) = LOWER(:email)
            LIMIT 1',
            ['email' => trim($email)]
        );

        if ($row === null) {
            return null;
        }

        return new User(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            fullName: (string) $row['full_name'],
            phone: $row['phone'] !== null
                ? (string) $row['phone']
                : null,
            isActive: in_array(
                $row['is_active'],
                [true, 1, '1', 't', 'true'],
                true
            ),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

}