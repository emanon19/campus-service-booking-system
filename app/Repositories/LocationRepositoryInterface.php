<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Location;
use App\Support\SearchCriteria;

interface LocationRepositoryInterface
{
    /**
     * @param int $id
     */
    public function findById(int $id): ?Location;

    /**
     * @param string $name
     */
    public function findByName(string $name): ?Location;

    /**
     * @param SearchCriteria $criteria
     * @return array{
     *     items: Location[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array;

    /**
     * @param int $page
     * @param int $perPage
     * @return array{
     *     items: Location[],
     *     total: int,
     *     page: int,
     *     per_page: int,
     *     total_pages: int
     * }
     */
    public function paginate(int $page, int $perPage): array;

    /**
     * @param bool $activeOnly
     * @return Location[]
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
    public function existsByName(
        string $name,
        ?int $excludeId = null
    ): bool;

    /**
     * @param Location $location
     */
    public function create(Location $location): Location;

    /**
     * @param Location $location
     */
    public function save(Location $location): Location;

    /**
     * @param int $id
     */
    public function deactivate(int $id): bool;

    /**
     * @param int $id
     */
    public function activate(int $id): bool;

    /**
     * @param int $locationId
     */
    public function countResources(int $locationId): int;

    /**
     * @param int $locationId
     */
    public function hasResources(int $locationId): bool;
}