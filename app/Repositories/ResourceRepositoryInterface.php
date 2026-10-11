<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Resource;
use App\Support\SearchCriteria;

interface ResourceRepositoryInterface
{
    /**
     * @param int $id
     * @return Resource|null
     */
    public function findById(int $id): ?Resource;

    /**
     * @param string $code
     * @return Resource|null
     */
    public function findByCode(string $code): ?Resource;

    /**
     * @param int $resourceTypeId
     * @return bool
     */
    public function existsByResourceTypeId(int $resourceTypeId): bool;

    /**
     * @param int $locationId
     * @return bool
     */
    public function existsByLocationId(int $locationId): bool;

    /**
     * Search resources using the supplied criteria.
     *
     * @param SearchCriteria $criteria Search criteria.
     * @return array{
     *     items: Resource[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array;

    /**
     * @param Resource $resource
     * @return Resource
     */
    public function create(Resource $resource): Resource;

    /**
     * @param Resource $resource
     * @return Resource
     */
    public function update(Resource $resource): Resource;

    /**
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool;

    /**
     * @return Resource[]
     */
    public function findActive(): array;

    /**
     * Check whether a supervisor is assigned to a resource.
     *
     * @param int $resourceId Resource ID.
     * @param int $supervisorId Supervisor user ID.
     * @return bool True when the assignment exists.
     */
    public function isSupervisorAssigned(
        int $resourceId,
        int $supervisorId
    ): bool;
}