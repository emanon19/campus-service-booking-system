<?php

declare(strict_types=1);

namespace App\Repositories;

interface RepositoryInterface
{
    /**
     * Find one record by primary key.
     */
    public function find(int|string $id): ?array;

    /**
     * Retrieve all records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array;

    /**
     * Count all records.
     */
    public function count(): int;

    /**
     * Insert one record and return its primary key.
     *
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int|string;

    /**
     * Update one record by primary key.
     *
     * @param array<string, mixed> $data
     */
    public function update(int|string $id, array $data): int;

    /**
     * Delete one record by primary key.
     */
    public function delete(int|string $id): int;

    /**
     * Check whether a record exists by primary key.
     */
    public function exists(int|string $id): bool;
}