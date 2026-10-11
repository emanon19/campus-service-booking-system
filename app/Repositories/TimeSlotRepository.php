<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TimeSlot;
use App\Support\SearchCriteria;

final class TimeSlotRepository extends BaseRepository
{
    protected string $table = 'time_slots';

    /**
     * Create a time slot.
     *
     * @param TimeSlot $timeSlot
     * @return TimeSlot
     */
    public function create(TimeSlot $timeSlot): TimeSlot
    {
        $id = $this->insertRecord([
            'slot_date' => $timeSlot->getSlotDate(),
            'start_time' => $timeSlot->getStartTime(),
            'end_time' => $timeSlot->getEndTime(),
            'is_peak' => $timeSlot->isPeak(),
            'is_active' => $timeSlot->isActive(),
        ]);

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new \RuntimeException(
                'Created time slot could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * Find a time slot by primary key.
     *
     * @param int $id
     * @return TimeSlot|null
     */
    public function findById(int $id): ?TimeSlot
    {
        $sql = '
            SELECT
                id,
                slot_date,
                start_time,
                end_time,
                is_peak,
                is_active,
                created_at
            FROM time_slots
            WHERE id = :id
            LIMIT 1
        ';

        $row = $this->fetchOne($sql, [
            'id' => $id,
        ]);

        return $row !== null
            ? TimeSlot::fromArray($row)
            : null;
    }

    /**
     * Find time slots using search criteria.
     *
     * Supported filters:
     * - slot_date
     * - date_from
     * - date_to
     * - is_peak
     * - is_active
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, TimeSlot>
     */
    public function findAll(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        $where = [];
        $parameters = [];

        $this->applyFilters(
            $criteria,
            $where,
            $parameters
        );

        $sql = '
            SELECT
                id,
                slot_date,
                start_time,
                end_time,
                is_peak,
                is_active,
                created_at
            FROM time_slots
        ';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= $this->buildOrderBy($criteria);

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
            static fn (array $row): TimeSlot =>
                TimeSlot::fromArray($row),
            $rows
        );
    }

    /**
     * Find active time slots.
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, TimeSlot>
     */
    public function findActive(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        return $this->findAll(
            $criteria->withFilters([
                'is_active' => true,
            ])
        );
    }

    /**
     * Find peak time slots.
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, TimeSlot>
     */
    public function findPeak(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        return $this->findAll(
            $criteria->withFilters([
                'is_peak' => true,
            ])
        );
    }

    /**
     * Find off-peak time slots.
     *
     * @param SearchCriteria|null $criteria
     * @return array<int, TimeSlot>
     */
    public function findOffPeak(
        ?SearchCriteria $criteria = null
    ): array {
        $criteria ??= new SearchCriteria();

        return $this->findAll(
            $criteria->withFilters([
                'is_peak' => false,
            ])
        );
    }

    /**
     * Update a time slot.
     *
     * @param TimeSlot $timeSlot
     * @return TimeSlot
     */
    public function update(TimeSlot $timeSlot): TimeSlot
    {
        $id = $timeSlot->getId();

        if ($id === null) {
            throw new \RuntimeException(
                'Cannot update a time slot without an ID.'
            );
        }

        $affectedRows = $this->updateRecord(
            $id,
            [
                'slot_date' => $timeSlot->getSlotDate(),
                'start_time' => $timeSlot->getStartTime(),
                'end_time' => $timeSlot->getEndTime(),
                'is_peak' => $timeSlot->isPeak(),
                'is_active' => $timeSlot->isActive(),
            ]
        );

        if ($affectedRows === 0 && !$this->recordExists($id)) {
            throw new \RuntimeException(
                'Time slot does not exist.'
            );
        }

        $updated = $this->findById($id);

        if ($updated === null) {
            throw new \RuntimeException(
                'Updated time slot could not be retrieved.'
            );
        }

        return $updated;
    }

    /**
     * Check whether a booking references a time slot.
     *
     * @param int $id Time slot ID.
     * @return bool True when at least one booking references the slot.
     */
    public function hasBookingReference(int $id): bool
    {
        $result = $this->fetchColumn(
            'SELECT EXISTS (
                SELECT 1
                FROM bookings
                WHERE time_slot_id = :id
            )',
            ['id' => $id]
        );

        return in_array(
            $result,
            [true, 1, '1', 't', 'true'],
            true
        );
    }

    /**
     * Delete a time slot by primary key.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->deleteRecord($id) > 0;
    }

    /**
     * Check whether a time slot exists.
     *
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->recordExists($id);
    }

    /**
     * Apply supported search filters.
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
        if ($criteria->hasFilter('slot_date')) {
            $where[] = 'slot_date = :slot_date';
            $parameters['slot_date'] = $criteria->filter('slot_date');
        }

        if ($criteria->hasFilter('date_from')) {
            $where[] = 'slot_date >= :date_from';
            $parameters['date_from'] = $criteria->filter('date_from');
        }

        if ($criteria->hasFilter('date_to')) {
            $where[] = 'slot_date <= :date_to';
            $parameters['date_to'] = $criteria->filter('date_to');
        }

        if ($criteria->hasFilter('is_peak')) {
            $where[] = 'is_peak = :is_peak';
            $parameters['is_peak'] = $criteria->filter('is_peak');
        }

        if ($criteria->hasFilter('is_active')) {
            $where[] = 'is_active = :is_active';
            $parameters['is_active'] = $criteria->filter('is_active');
        }
    }

    /**
     * Build the repository-owned whitelist for sorting.
     *
     * @param SearchCriteria $criteria
     * @return string
     */
    private function buildOrderBy(
        SearchCriteria $criteria
    ): string {
        $allowedSortColumns = [
            'id' => 'id',
            'slot_date' => 'slot_date',
            'start_time' => 'start_time',
            'end_time' => 'end_time',
            'is_peak' => 'is_peak',
            'is_active' => 'is_active',
            'created_at' => 'created_at',
        ];

        $sort = $criteria->sort();

        if ($sort === []) {
            return '
                ORDER BY
                    slot_date ASC,
                    start_time ASC,
                    end_time ASC,
                    id ASC
            ';
        }

        $parts = [];

        foreach ($sort as $column => $direction) {
            if (!isset($allowedSortColumns[$column])) {
                continue;
            }

            $parts[] = sprintf(
                '%s %s',
                $this->quoteIdentifier($allowedSortColumns[$column]),
                strtoupper($direction)
            );
        }

        if ($parts === []) {
            return '
                ORDER BY
                    slot_date ASC,
                    start_time ASC,
                    end_time ASC,
                    id ASC
            ';
        }

        if (!in_array('id', array_keys($sort), true)) {
            $parts[] = '"id" ASC';
        }

        return ' ORDER BY ' . implode(', ', $parts);
    }
}