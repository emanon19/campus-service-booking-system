<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BookingApproval;
use InvalidArgumentException;
use RuntimeException;

final class BookingApprovalRepository extends BaseRepository
{
    protected string $table = 'booking_approvals';

    /**
     * Create an approval record.
     *
     * @param BookingApproval $approval Approval to persist.
     * @return BookingApproval Persisted approval.
     */
    public function create(BookingApproval $approval): BookingApproval
    {
        $id = $this->insertRecord([
            'booking_id' => $approval->getBookingId(),
            'supervisor_id' => $approval->getSupervisorId(),
            'status' => $approval->getStatus(),
            'comment' => $approval->getComment(),
            'decided_at' => $approval->getDecidedAt(),
        ]);

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new RuntimeException(
                'Created booking approval could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * Find an approval by its primary key.
     *
     * @param int $id Approval identifier.
     * @return BookingApproval|null
     */
    public function findById(int $id): ?BookingApproval
    {
        $this->assertPositiveId($id, 'Approval ID');

        $row = $this->fetchOne(
            'SELECT
                id,
                booking_id,
                supervisor_id,
                status,
                comment,
                decided_at,
                created_at,
                updated_at
             FROM booking_approvals
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );

        return $row !== null
            ? BookingApproval::fromArray($row)
            : null;
    }

    /**
     * Find an approval by its booking.
     *
     * @param int $bookingId Booking identifier.
     * @return BookingApproval|null
     */
    public function findByBookingId(int $bookingId): ?BookingApproval
    {
        $this->assertPositiveId($bookingId, 'Booking ID');

        $row = $this->fetchOne(
            'SELECT
                id,
                booking_id,
                supervisor_id,
                status,
                comment,
                decided_at,
                created_at,
                updated_at
             FROM booking_approvals
             WHERE booking_id = :booking_id
             LIMIT 1',
            ['booking_id' => $bookingId]
        );

        return $row !== null
            ? BookingApproval::fromArray($row)
            : null;
    }

    /**
     * Find an approval by booking and lock it for update.
     *
     * Call inside an active transaction. Lock the booking row first
     * when processing an approval decision.
     *
     * @param int $bookingId Booking identifier.
     * @return BookingApproval|null
     */
    public function findByBookingIdForUpdate(
        int $bookingId
    ): ?BookingApproval {
        $this->assertPositiveId($bookingId, 'Booking ID');

        $row = $this->fetchOne(
            'SELECT
                id,
                booking_id,
                supervisor_id,
                status,
                comment,
                decided_at,
                created_at,
                updated_at
             FROM booking_approvals
             WHERE booking_id = :booking_id
             LIMIT 1
             FOR UPDATE',
            ['booking_id' => $bookingId]
        );

        return $row !== null
            ? BookingApproval::fromArray($row)
            : null;
    }

    /**
     * Find approvals assigned to a supervisor.
     *
     * @param int $supervisorId Supervisor identifier.
     * @param string|null $status Optional approval status filter.
     * @param int|null $limit Maximum number of records.
     * @param int|null $offset Number of records to skip.
     * @return array<int, BookingApproval>
     */
    public function findBySupervisorId(
        int $supervisorId,
        ?string $status = null,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $this->assertPositiveId($supervisorId, 'Supervisor ID');

        if ($status !== null && !BookingApproval::isValidStatus($status)) {
            throw new InvalidArgumentException(
                sprintf('Invalid booking approval status "%s".', $status)
            );
        }

        $this->assertPagination($limit, $offset);

        $sql = 'SELECT
                    id,
                    booking_id,
                    supervisor_id,
                    status,
                    comment,
                    decided_at,
                    created_at,
                    updated_at
                FROM booking_approvals
                WHERE supervisor_id = :supervisor_id';

        $parameters = [
            'supervisor_id' => $supervisorId,
        ];

        if ($status !== null) {
            $sql .= ' AND status = :status';
            $parameters['status'] = $status;
        }

        $sql .= ' ORDER BY created_at DESC, id DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT :limit';
            $parameters['limit'] = $limit;
        }

        if ($offset !== null) {
            $sql .= ' OFFSET :offset';
            $parameters['offset'] = $offset;
        }

        return array_map(
            static fn (array $row): BookingApproval =>
                BookingApproval::fromArray($row),
            $this->fetchAll($sql, $parameters)
        );
    }

    /**
     * Update an approval decision.
     *
     * This method does not update the associated booking status.
     * Both changes must be coordinated by the approval service
     * within the same transaction.
     *
     * @param BookingApproval $approval Approval with updated decision.
     * @return bool True when a record was updated.
     */
    public function updateDecision(BookingApproval $approval): bool
    {
        $id = $approval->getId();

        if ($id === null) {
            throw new InvalidArgumentException(
                'Approval ID is required to update a decision.'
            );
        }

        if ($approval->getStatus() === BookingApproval::PENDING) {
            throw new InvalidArgumentException(
                'An approval decision must be approved or rejected.'
            );
        }

        if ($approval->getDecidedAt() === null) {
            throw new InvalidArgumentException(
                'Decision timestamp is required.'
            );
        }

        return $this->updateRecord(
            $id,
            [
                'status' => $approval->getStatus(),
                'comment' => $approval->getComment(),
                'decided_at' => $approval->getDecidedAt(),
            ]
        ) > 0;
    }

    /**
     * Check whether an approval exists for a booking.
     *
     * @param int $bookingId Booking identifier.
     * @return bool
     */
    public function existsForBooking(int $bookingId): bool
    {
        $this->assertPositiveId($bookingId, 'Booking ID');

        return $this->fetchColumn(
            'SELECT 1
             FROM booking_approvals
             WHERE booking_id = :booking_id
             LIMIT 1',
            ['booking_id' => $bookingId]
        ) !== null;
    }

    /**
     * Count approvals assigned to a supervisor.
     *
     * @param int $supervisorId Supervisor identifier.
     * @param string|null $status Optional approval status filter.
     * @return int
     */
    public function countBySupervisorId(
        int $supervisorId,
        ?string $status = null
    ): int {
        $this->assertPositiveId($supervisorId, 'Supervisor ID');

        if ($status !== null && !BookingApproval::isValidStatus($status)) {
            throw new InvalidArgumentException(
                sprintf('Invalid booking approval status "%s".', $status)
            );
        }

        $sql = 'SELECT COUNT(*)
                FROM booking_approvals
                WHERE supervisor_id = :supervisor_id';

        $parameters = [
            'supervisor_id' => $supervisorId,
        ];

        if ($status !== null) {
            $sql .= ' AND status = :status';
            $parameters['status'] = $status;
        }

        return (int) $this->fetchColumn($sql, $parameters);
    }

    private function assertPositiveId(int $id, string $name): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be greater than zero.', $name)
            );
        }
    }

    private function assertPagination(
        ?int $limit,
        ?int $offset
    ): void {
        if ($limit !== null && $limit <= 0) {
            throw new InvalidArgumentException(
                'Limit must be greater than zero.'
            );
        }

        if ($offset !== null && $offset < 0) {
            throw new InvalidArgumentException(
                'Offset cannot be negative.'
            );
        }
    }
}