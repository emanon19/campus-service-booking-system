<?php

declare(strict_types=1);

namespace App\Repositories;

final class AvailabilityRepository extends BaseRepository
{
    protected string $table = 'bookings';

    /**
     * Check whether an active booking exists for a resource and time slot.
     *
     * Active bookings are pending or approved bookings.
     *
     * @param int $resourceId Resource ID.
     * @param int $timeSlotId Time slot ID.
     * @return bool True when an active booking exists.
     */
    public function hasActiveBooking(
        int $resourceId,
        int $timeSlotId
    ): bool {
        $sql = '
            SELECT 1
            FROM bookings
            WHERE resource_id = :resource_id
              AND time_slot_id = :time_slot_id
              AND status IN (\'pending\', \'approved\')
            LIMIT 1
        ';

        return $this->fetchColumn(
            $sql,
            [
                'resource_id' => $resourceId,
                'time_slot_id' => $timeSlotId,
            ]
        ) !== null;
    }
}