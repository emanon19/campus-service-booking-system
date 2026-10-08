<?php

declare(strict_types=1);

namespace App\Repositories;

final class AvailabilityRepository extends BaseRepository
{
    protected string $table = 'bookings';

    /**
     * Check whether an active booking exists for a resource and time slot.
     *
     * @param int $resourceId Resource ID.
     * @param int $timeSlotId Time slot ID.
     * @return bool
     */
    public function hasActiveBooking(
        int $resourceId,
        int $timeSlotId
    ): bool {
        $sql = '
            SELECT EXISTS (
                SELECT 1
                FROM bookings
                WHERE resource_id = :resource_id
                  AND time_slot_id = :time_slot_id
                  AND status IN (\'pending\', \'approved\')
            )
        ';

        return (bool) $this->fetchColumn(
            $sql,
            [
                'resource_id' => $resourceId,
                'time_slot_id' => $timeSlotId,
            ]
        );
    }
}