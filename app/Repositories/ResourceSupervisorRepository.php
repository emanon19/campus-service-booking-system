<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;

final class ResourceSupervisorRepository extends BaseRepository
{
    protected string $table = 'resource_supervisors';

    /**
     * Find every supervisor assigned to a resource.
     *
     * @param int $resourceId Resource identifier.
     * @return list<int>
     */
    public function findSupervisorIdsForResource(int $resourceId): array
    {
        $this->assertResourceId($resourceId);

        $rows = $this->fetchAll(
            'SELECT supervisor_id
             FROM resource_supervisors
             WHERE resource_id = :resource_id
             ORDER BY supervisor_id ASC',
            ['resource_id' => $resourceId]
        );

        return array_values(array_map(
            static fn (array $row): int => (int) $row['supervisor_id'],
            $rows
        ));
    }

    /**
     * Find the lowest-ID supervisor assigned to a resource.
     *
     * @param int $resourceId Resource identifier.
     */
    public function findLowestSupervisorIdForResource(
        int $resourceId
    ): ?int {
        $this->assertResourceId($resourceId);

        $supervisorId = $this->fetchColumn(
            'SELECT supervisor_id
             FROM resource_supervisors
             WHERE resource_id = :resource_id
             ORDER BY supervisor_id ASC
             LIMIT 1',
            ['resource_id' => $resourceId]
        );

        return $supervisorId === null
            ? null
            : (int) $supervisorId;
    }

    private function assertResourceId(int $resourceId): void
    {
        if ($resourceId <= 0) {
            throw new InvalidArgumentException(
                'Resource ID must be greater than zero.'
            );
        }
    }
}