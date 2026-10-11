<?php

declare(strict_types=1);

namespace App\Repositories;

interface UserRepositoryInterface
{
    /**
     * Retrieve a paginated, filtered list of public user fields.
     *
     * @param array<string, mixed> $filters Supported filters: search, is_active.
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function paginate(
        array $filters = [],
        int $page = 1,
        int $perPage = 20
    ): array;

    /**
     * Find a user without exposing its password hash.
     *
     * @param int $id User ID.
     * @return array<string, mixed>|null Public user data or null.
     */
    public function findPublicById(int $id): ?array;

    /**
     * Check whether a username is already used.
     *
     * @param string $username Username to check.
     * @param int|null $excludeId User ID to exclude during updates.
     */
    public function usernameExists(
        string $username,
        ?int $excludeId = null
    ): bool;

    /**
     * Check whether an email address is already used.
     *
     * @param string $email Email address to check.
     * @param int|null $excludeId User ID to exclude during updates.
     */
    public function emailExists(
        string $email,
        ?int $excludeId = null
    ): bool;

    /**
     * Create a user account.
     *
     * @param array<string, mixed> $data Validated user fields, including password_hash.
     * @return array<string, mixed> Created user without its password hash.
     */
    public function create(array $data): array;

    /**
     * Update a user's profile fields.
     *
     * @param int $id User ID.
     * @param array<string, mixed> $data Validated fields to update.
     * @return array<string, mixed>|null Updated public user data or null.
     */
    public function update(int $id, array $data): ?array;

    /**
     * Activate or deactivate an account.
     *
     * @param int $id User ID.
     * @param bool $isActive Desired account state.
     * @return array<string, mixed>|null Updated public user data or null.
     */
    public function setActive(int $id, bool $isActive): ?array;

    /**
     * Find a user by ID.
     *
     * @param int $id User ID.
     */
    public function findById(int $id): ?\App\Models\User;
}