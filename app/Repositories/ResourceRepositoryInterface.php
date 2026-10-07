<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Resource;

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
}