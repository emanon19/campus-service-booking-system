<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ResourceType;

interface ResourceTypeRepositoryInterface extends RepositoryInterface
{
    /**
     * @param int $id
     */
    public function findById(int $id): ?ResourceType;

    /**
     * @param string $name
     */
    public function findByName(string $name): ?ResourceType;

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
    public function paginate(int $page, int $perPage): array;

    /**
     * @param bool $activeOnly
     * @return ResourceType[]
     */
    public function findAll(bool $activeOnly = false): array;

    /**
     * @param int $id
     */
    public function exists(int $id): bool;

    /**
     * @param string $name
     * @param int|null $excludeId
     */
    public function existsByName(string $name, ?int $excludeId = null): bool;

    /**
     * @param ResourceType $resourceType
     */
    public function create(ResourceType $resourceType): ResourceType;

    /**
     * @param ResourceType $resourceType
     */
    public function update(ResourceType $resourceType): ResourceType;

    /**
     * @param int $id
     */
    public function deactivate(int $id): bool;

    /**
     * @param int $id
     */
    public function activate(int $id): bool;
}