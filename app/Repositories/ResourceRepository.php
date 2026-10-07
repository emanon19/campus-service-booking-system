<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Resource;
use RuntimeException;

final class ResourceRepository extends BaseRepository implements ResourceRepositoryInterface
{
    protected string $table = 'resources';

    /**
     * Find a resource by ID.
     *
     * @param int $id
     * @return Resource|null
     */
    public function findById(int $id): ?Resource
    {
        $row = $this->fetchOne(
            sprintf(
                'SELECT id, resource_type_id, location_id, name, code,
                        description, capacity, status, is_active,
                        created_at, updated_at
                 FROM %s
                 WHERE id = :id
                 LIMIT 1',
                $this->quoteIdentifier($this->table)
            ),
            [
                'id' => $id,
            ]
        );

        return $row !== null
            ? $this->hydrate($row)
            : null;
    }

    /**
     * Find a resource by unique code.
     *
     * @param string $code
     * @return Resource|null
     */
    public function findByCode(string $code): ?Resource
    {
        $row = $this->fetchOne(
            sprintf(
                'SELECT id, resource_type_id, location_id, name, code,
                        description, capacity, status, is_active,
                        created_at, updated_at
                 FROM %s
                 WHERE code = :code
                 LIMIT 1',
                $this->quoteIdentifier($this->table)
            ),
            [
                'code' => $code,
            ]
        );

        return $row !== null
            ? $this->hydrate($row)
            : null;
    }

    /**
     * Check whether resources use a resource type.
     *
     * @param int $resourceTypeId
     * @return bool
     */
    public function existsByResourceTypeId(
        int $resourceTypeId
    ): bool {
        return (bool) $this->fetchColumn(
            sprintf(
                'SELECT EXISTS (
                    SELECT 1
                    FROM %s
                    WHERE resource_type_id = :resource_type_id
                )',
                $this->quoteIdentifier($this->table)
            ),
            [
                'resource_type_id' => $resourceTypeId,
            ]
        );
    }

    /**
     * Check whether resources use a location.
     *
     * @param int $locationId
     * @return bool
     */
    public function existsByLocationId(
        int $locationId
    ): bool {
        return (bool) $this->fetchColumn(
            sprintf(
                'SELECT EXISTS (
                    SELECT 1
                    FROM %s
                    WHERE location_id = :location_id
                )',
                $this->quoteIdentifier($this->table)
            ),
            [
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * Create a resource.
     *
     * @param Resource $resource
     * @return Resource
     */
    public function create(Resource $resource): Resource
    {
        $id = $this->insertRecord([
            'resource_type_id' => $resource->getResourceTypeId(),
            'location_id' => $resource->getLocationId(),
            'name' => $resource->getName(),
            'code' => $resource->getCode(),
            'description' => $resource->getDescription(),
            'capacity' => $resource->getCapacity(),
            'status' => $resource->getStatus(),
            'is_active' => $resource->isActive(),
        ]);

        return $this->findById((int) $id)
            ?? throw new RuntimeException(
                'Created resource could not be retrieved.'
            );
    }

    /**
     * Update a resource.
     *
     * @param Resource $resource
     * @return Resource
     */
    public function update(Resource $resource): Resource
    {
        $id = $resource->getId();

        if ($id === null) {
            throw new RuntimeException(
                'Resource ID is required for update.'
            );
        }

        $affectedRows = $this->updateRecord(
            $id,
            [
                'resource_type_id' => $resource->getResourceTypeId(),
                'location_id' => $resource->getLocationId(),
                'name' => $resource->getName(),
                'code' => $resource->getCode(),
                'description' => $resource->getDescription(),
                'capacity' => $resource->getCapacity(),
                'status' => $resource->getStatus(),
                'is_active' => $resource->isActive(),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        );

        if ($affectedRows === 0 && !$this->recordExists($id)) {
            throw new RuntimeException(
                'Resource not found.'
            );
        }

        return $this->findById($id)
            ?? throw new RuntimeException(
                'Updated resource could not be retrieved.'
            );
    }

    /**
     * Delete a resource.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->deleteRecord($id) > 0;
    }

    /**
     * Check whether a resource exists.
     *
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->recordExists($id);
    }

    /**
     * Find all active resources.
     *
     * @return Resource[]
     */
    public function findActive(): array
    {
        $rows = $this->fetchAll(
            sprintf(
                'SELECT id, resource_type_id, location_id, name, code,
                        description, capacity, status, is_active,
                        created_at, updated_at
                 FROM %s
                 WHERE is_active = TRUE
                 ORDER BY name ASC, id ASC',
                $this->quoteIdentifier($this->table)
            )
        );

        return array_map(
            fn (array $row): Resource => $this->hydrate($row),
            $rows
        );
    }

    /**
     * Hydrate a resource model from a database row.
     *
     * @param array<string, mixed> $row
     * @return Resource
     */
    private function hydrate(array $row): Resource
    {
        return new Resource(
            id: (int) $row['id'],
            resourceTypeId: (int) $row['resource_type_id'],
            locationId: (int) $row['location_id'],
            name: (string) $row['name'],
            code: (string) $row['code'],
            description: $row['description'] !== null
                ? (string) $row['description']
                : null,
            capacity: $row['capacity'] !== null
                ? (int) $row['capacity']
                : null,
            status: (string) $row['status'],
            isActive: (bool) $row['is_active'],
            createdAt: $row['created_at'] !== null
                ? (string) $row['created_at']
                : null,
            updatedAt: $row['updated_at'] !== null
                ? (string) $row['updated_at']
                : null,
        );
    }
}