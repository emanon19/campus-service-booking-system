<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Resource;
use App\Support\SearchCriteria;

interface ResourceRepositoryInterface
{
    public function findById(int $id): ?Resource;

    public function findByCode(string $code): ?Resource;

    public function existsByResourceTypeId(int $resourceTypeId): bool;

    public function existsByLocationId(int $locationId): bool;

    /**
     * Check whether a resource is referenced by bookings or supervisors.
     *
     * @param int $resourceId Resource ID.
     * @return bool
     */
    public function hasReferences(int $resourceId): bool;

    /**
     * @param SearchCriteria $criteria Search criteria.
     * @return array{
     *     items: Resource[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array;

    public function create(Resource $resource): Resource;

    public function update(Resource $resource): Resource;

    public function delete(int $id): bool;

    public function exists(int $id): bool;

    /**
     * @return Resource[]
     */
    public function findActive(): array;

    /**
     * @param int $resourceId Resource ID.
     * @param int $supervisorId Supervisor user ID.
     * @return bool
     */
    public function isSupervisorAssigned(
        int $resourceId,
        int $supervisorId
    ): bool;
}