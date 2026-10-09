<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;

final class ResourceSupervisorRepository extends BaseRepository
{
    protected string $table = 'resource_supervisors';

    /**
     * Find the lowest-ID supervisor assigned to a resource.
     *
     * @param int $resourceId Resource identifier.
     * @return int|null Assigned supervisor ID, or null when unassigned.
     */
    public function findLowestSupervisorIdForResource(
        int $resourceId
    ): ?int {
        if ($resourceId <= 0) {
            throw new InvalidArgumentException(
                'Resource ID must be greater than zero.'
            );
        }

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
}
