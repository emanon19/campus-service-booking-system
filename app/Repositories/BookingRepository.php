<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Booking;
use App\Support\SearchCriteria;
use DateTimeInterface;
use InvalidArgumentException;

final class BookingRepository extends BaseRepository
{
    protected string $table = 'bookings';

    /**
     * Create a booking record.
     *
     * @param Booking $booking
     * @return Booking
     */
    public function create(Booking $booking): Booking
    {
        $id = $this->insertRecord([
            'user_id' => $booking->getUserId(),
            'resource_id' => $booking->getResourceId(),
            'time_slot_id' => $booking->getTimeSlotId(),
            'purpose' => $booking->getPurpose(),
            'status' => $booking->getStatus(),
            'cancelled_at' => $booking->getCancelledAt(),
        ]);

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new \RuntimeException(
                'Created booking could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * Find a booking by its primary key.
     *
     * @param int $id
     * @return Booking|null
     */
    public function findById(int $id): ?Booking
    {
        $row = $this->fetchOne(
            'SELECT
                id,
                user_id,
                resource_id,
                time_slot_id,
                purpose,
                status,
                created_at,
                updated_at,
                cancelled_at
             FROM bookings
             WHERE id = :id
             LIMIT 1',
            [
                'id' => $id,
            ]
        );

        return $row !== null
            ? Booking::fromArray($row)
            : null;
    }

    /**
     * Find all bookings belonging to a user.
     *
     * @param int $userId
     * @return array<int, Booking>
     */
    public function findByUserId(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT
                id,
                user_id,
                resource_id,
                time_slot_id,
                purpose,
                status,
                created_at,
                updated_at,
                cancelled_at
             FROM bookings
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC',
            [
                'user_id' => $userId,
            ]
        );

        return array_map(
            static fn (array $row): Booking =>
                Booking::fromArray($row),
            $rows
        );
    }

    /**
     * Update mutable booking fields.
     *
     * Booking status transitions are handled separately.
     *
     * @param Booking $booking
     * @return bool
     */
    public function update(Booking $booking): bool
    {
        $id = $booking->getId();

        if ($id === null) {
            throw new InvalidArgumentException(
                'Booking ID is required for update.'
            );
        }

        return $this->updateRecord(
            $id,
            [
                'user_id' => $booking->getUserId(),
                'resource_id' => $booking->getResourceId(),
                'time_slot_id' => $booking->getTimeSlotId(),
                'purpose' => $booking->getPurpose(),
            ]
        ) > 0;
    }

    /**
     * Update the status of a booking.
     *
     * @param int $id
     * @param string $status
     * @param string|null $cancelledAt
     * @return bool
     */
    public function updateStatus(
        int $id,
        string $status,
        ?string $cancelledAt = null
    ): bool {
        return $this->updateRecord(
            $id,
            [
                'status' => $status,
                'cancelled_at' => $cancelledAt,
            ]
        ) > 0;
    }

    /**
     * Cancel a booking.
     *
     * @param int $id
     * @param string $cancelledAt
     * @return bool
     */
    public function cancel(
        int $id,
        string $cancelledAt
    ): bool {
        return $this->updateRecord(
            $id,
            [
                'status' => 'cancelled',
                'cancelled_at' => $cancelledAt,
            ]
        ) > 0;
    }

    /**
     * Determine whether an active booking already occupies a resource slot.
     *
     * Active bookings are pending or approved bookings.
     *
     * @param int $resourceId
     * @param int $timeSlotId
     * @param int|null $excludeBookingId
     * @return bool
     */
    public function hasActiveConflict(
        int $resourceId,
        int $timeSlotId,
        ?int $excludeBookingId = null
    ): bool {
        $sql = 'SELECT 1
                FROM bookings
                WHERE resource_id = :resource_id
                  AND time_slot_id = :time_slot_id
                  AND status IN (\'pending\', \'approved\')';

        $parameters = [
            'resource_id' => $resourceId,
            'time_slot_id' => $timeSlotId,
        ];

        if ($excludeBookingId !== null) {
            $sql .= ' AND id <> :exclude_booking_id';

            $parameters['exclude_booking_id'] = $excludeBookingId;
        }

        $sql .= ' LIMIT 1';

        return $this->fetchColumn(
            $sql,
            $parameters
        ) !== null;
    }

    
    /**
     * Count active peak-hour bookings for a user within the ISO week
     * containing the supplied date.
     *
     * @param int $userId User identifier.
     * @param DateTimeInterface $date Date used to determine the week.
     * @param int|null $excludeBookingId Booking excluded from the count.
     * @return int Number of active peak-hour bookings.
     */
    public function countActivePeakBookingsForUserInWeek(
        int $userId,
        DateTimeInterface $date,
        ?int $excludeBookingId = null
    ): int {
        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be greater than zero.'
            );
        }

        if ($excludeBookingId !== null && $excludeBookingId <= 0) {
            throw new InvalidArgumentException(
                'Excluded booking ID must be greater than zero.'
            );
        }

        $date = \DateTimeImmutable::createFromInterface($date);
        $weekStart = $date->modify('monday this week')->format('Y-m-d');
        $weekEnd = $date->modify('monday this week')
            ->modify('+7 days')
            ->format('Y-m-d');

        $sql = 'SELECT COUNT(*)
                FROM bookings b
                INNER JOIN time_slots ts ON ts.id = b.time_slot_id
                WHERE b.user_id = :user_id
                AND b.status IN (\'pending\', \'approved\')
                AND ts.is_peak = TRUE
                AND ts.slot_date >= :week_start
                AND ts.slot_date < :week_end';

        $parameters = [
            'user_id' => $userId,
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
        ];

        if ($excludeBookingId !== null) {
            $sql .= ' AND b.id <> :exclude_booking_id';
            $parameters['exclude_booking_id'] = $excludeBookingId;
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    /**
     * Search bookings using filters, free-text search, sorting and pagination.
     *
     * Supported filters:
     * - user_id
     * - resource_id
     * - time_slot_id
     * - status
     *
     * @param SearchCriteria $criteria
     * @return array<int, Booking>
     */
    public function search(SearchCriteria $criteria): array
    {
        $where = [];
        $parameters = [];

        $this->applyFilters(
            $criteria,
            $where,
            $parameters
        );

        $this->applySearch(
            $criteria,
            $where,
            $parameters
        );

        $sql = 'SELECT
                    id,
                    user_id,
                    resource_id,
                    time_slot_id,
                    purpose,
                    status,
                    created_at,
                    updated_at,
                    cancelled_at
                FROM bookings';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ' . $this->buildOrderBy($criteria);

        if ($criteria->limit() !== null) {
            $sql .= ' LIMIT :limit';

            $parameters['limit'] = $criteria->limit();
        }

        if ($criteria->offset() !== null) {
            $sql .= ' OFFSET :offset';

            $parameters['offset'] = $criteria->offset();
        }

        $rows = $this->fetchAll(
            $sql,
            $parameters
        );

        return array_map(
            static fn (array $row): Booking =>
                Booking::fromArray($row),
            $rows
        );
    }

    /**
     * Count bookings matching search criteria.
     *
     * Pagination is intentionally excluded from the count.
     *
     * @param SearchCriteria $criteria
     * @return int
     */
    public function count(SearchCriteria $criteria): int
    {
        $where = [];
        $parameters = [];

        $this->applyFilters(
            $criteria,
            $where,
            $parameters
        );

        $this->applySearch(
            $criteria,
            $where,
            $parameters
        );

        $sql = 'SELECT COUNT(*)
                FROM bookings';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        return (int) $this->fetchColumn(
            $sql,
            $parameters
        );
    }

    /**
     * Apply supported booking filters.
     *
     * @param SearchCriteria $criteria
     * @param array<int, string> $where
     * @param array<string, mixed> $parameters
     */
    private function applyFilters(
        SearchCriteria $criteria,
        array &$where,
        array &$parameters
    ): void {
        $filterDefinitions = [
            'user_id' => 'user_id',
            'resource_id' => 'resource_id',
            'time_slot_id' => 'time_slot_id',
            'status' => 'status',
        ];

        foreach ($filterDefinitions as $filter => $column) {
            if (!$criteria->hasFilter($filter)) {
                continue;
            }

            $value = $criteria->filter($filter);

            if ($value === null) {
                $where[] = sprintf(
                    '%s IS NULL',
                    $this->quoteIdentifier($column)
                );

                continue;
            }

            $parameter = 'filter_' . $filter;

            $where[] = sprintf(
                '%s = :%s',
                $this->quoteIdentifier($column),
                $parameter
            );

            $parameters[$parameter] = $value;
        }
    }

    /**
     * Apply free-text booking search.
     *
     * Search covers booking purpose and status.
     *
     * @param SearchCriteria $criteria
     * @param array<int, string> $where
     * @param array<string, mixed> $parameters
     */
    private function applySearch(
        SearchCriteria $criteria,
        array &$where,
        array &$parameters
    ): void {
        if (!$criteria->hasSearch()) {
            return;
        }

        $where[] = '(
            purpose ILIKE :search
            OR status ILIKE :search
        )';

        $parameters['search'] = '%' . trim(
            (string) $criteria->search()
        ) . '%';
    }

    /**
     * Build a whitelisted ORDER BY clause.
     *
     * @param SearchCriteria $criteria
     * @return string
     */
    private function buildOrderBy(
        SearchCriteria $criteria
    ): string {
        $allowedColumns = [
            'id' => 'id',
            'user_id' => 'user_id',
            'resource_id' => 'resource_id',
            'time_slot_id' => 'time_slot_id',
            'status' => 'status',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];

        $sort = $criteria->sort();

        if ($sort === []) {
            return '"created_at" DESC, "id" DESC';
        }

        $parts = [];

        foreach ($sort as $column => $direction) {
            if (!isset($allowedColumns[$column])) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Unsupported booking sort column: %s',
                        $column
                    )
                );
            }

            $parts[] = sprintf(
                '%s %s',
                $this->quoteIdentifier(
                    $allowedColumns[$column]
                ),
                strtoupper(trim($direction))
            );
        }

        return implode(', ', $parts);
    }

        /**
     * Find a booking by ID and lock its row for update.
     *
     * @param int $id Booking identifier.
     * @return Booking|null Locked booking or null when not found.
     */
    public function findByIdForUpdate(int $id): ?Booking
    {
        $row = $this->fetchOne(
            'SELECT
                id,
                user_id,
                resource_id,
                time_slot_id,
                purpose,
                status,
                created_at,
                updated_at,
                cancelled_at
             FROM bookings
             WHERE id = :id
             LIMIT 1
             FOR UPDATE',
            [
                'id' => $id,
            ]
        );

        return $row !== null
            ? Booking::fromArray($row)
            : null;
    }

    /**
     * Lock the resource and time-slot rows used by a booking operation.
     *
     * Locking both rows serializes concurrent operations targeting the
     * same resource/time-slot pair before conflict detection.
     *
     * @param int $resourceId Resource identifier.
     * @param int $timeSlotId Time-slot identifier.
     */
    public function lockResourceAndTimeSlot(
        int $resourceId,
        int $timeSlotId
    ): void {
        $this->fetchAll(
            'SELECT
                r.id AS resource_id,
                ts.id AS time_slot_id
             FROM resources r
             CROSS JOIN time_slots ts
             WHERE r.id = :resource_id
               AND ts.id = :time_slot_id
             FOR UPDATE OF r, ts',
            [
                'resource_id' => $resourceId,
                'time_slot_id' => $timeSlotId,
            ]
        );
    }

    /**
     * Lock a user's row to serialize weekly booking-limit checks.
     *
     * Must be called inside the booking transaction before counting
     * active peak-hour bookings.
     *
     * @param int $userId User identifier.
     */
    public function lockUserForBooking(int $userId): void
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be greater than zero.'
            );
        }

        $row = $this->fetchOne(
            'SELECT id
            FROM users
            WHERE id = :user_id
            FOR UPDATE',
            [
                'user_id' => $userId,
            ]
        );

        if ($row === null) {
            throw new \RuntimeException(
                'Cannot lock a user that does not exist.'
            );
        }
    }
}