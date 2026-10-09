<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use RuntimeException;

final class BookingStatusHistoryRepository extends BaseRepository
{
    protected string $table = 'booking_status_history';

    /**
     * Record a booking status transition.
     *
     * @param int $bookingId Booking identifier.
     * @param string|null $oldStatus Previous status.
     * @param string $newStatus New status.
     * @param int|null $changedBy User making the change.
     * @param string|null $reason Transition reason.
     * @return int Inserted history identifier.
     */
    public function create(
        int $bookingId,
        ?string $oldStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $reason = null
    ): int {
        if ($bookingId <= 0) {
            throw new InvalidArgumentException(
                'Booking ID must be greater than zero.'
            );
        }

        if ($changedBy !== null && $changedBy <= 0) {
            throw new InvalidArgumentException(
                'Changed-by user ID must be greater than zero.'
            );
        }

        if (trim($newStatus) === '') {
            throw new InvalidArgumentException(
                'New booking status cannot be empty.'
            );
        }

        $id = $this->insertRecord([
            'booking_id' => $bookingId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy,
            'reason' => $reason,
        ]);

        if (!is_int($id) && !ctype_digit((string) $id)) {
            throw new RuntimeException(
                'Booking status history could not be created.'
            );
        }

        return (int) $id;
    }
}