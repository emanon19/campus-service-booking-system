<?php

declare(strict_types=1);

namespace App\Validators;

use DateTimeImmutable;

final class ReportSearchCriteriaValidator extends AbstractValidator
{
    private const ALLOWED_FIELDS = [
        'start_date',
        'end_date',
        'status',
        'resource_id',
        'resource_type_id',
        'location_id',
        'user_id',
        'supervisor_id',
        'include_inactive',
        'page',
        'limit',
        'sort_by',
        'sort_direction',
    ];

    private const ALLOWED_STATUSES = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
        'completed',
    ];

    private const DEFAULT_SORT_COLUMNS = [
        'id',
        'booking_id',
        'resource_id',
        'resource_name',
        'resource_code',
        'resource_type_id',
        'resource_type_name',
        'location_id',
        'location_name',
        'user_id',
        'requester_name',
        'supervisor_id',
        'supervisor_name',
        'status',
        'approval_status',
        'booking_status',
        'slot_date',
        'week_start',
        'created_at',
        'decided_at',
        'total_bookings',
        'occupied_slots',
        'active_peak_bookings',
    ];

    /**
     * @param array<int, string>|null $allowedSortColumns
     * @param array<int, string>|null $allowedStatuses
     */
    public function __construct(
        private readonly ?array $allowedSortColumns = null,
        private readonly ?array $allowedStatuses = null
    ) {
    }

    protected function validateData(array $data): void
    {
        foreach (array_keys($data) as $field) {
            if (!in_array($field, self::ALLOWED_FIELDS, true)) {
                $this->addError(
                    (string) $field,
                    'This report parameter is not supported.'
                );
            }
        }

        $this->validateDate($data, 'start_date');
        $this->validateDate($data, 'end_date');
        $this->validateDateRange($data);

        $this->validateStatus($data);
        $this->validatePositiveInteger($data, 'resource_id');
        $this->validatePositiveInteger($data, 'resource_type_id');
        $this->validatePositiveInteger($data, 'location_id');
        $this->validatePositiveInteger($data, 'user_id');
        $this->validatePositiveInteger($data, 'supervisor_id');

        $this->validateBoolean($data, 'include_inactive');
        $this->validatePagination($data);
        $this->validateSorting($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateDate(array $data, string $field): void
    {
        if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
            return;
        }

        if (!is_string($data[$field])) {
            $this->addError($field, 'Date must use YYYY-MM-DD format.');

            return;
        }

        $value = $data[$field];
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || $date->format('Y-m-d') !== $value
            || (
                $errors !== false
                && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)
            )
        ) {
            $this->addError($field, 'Date must be a valid date in YYYY-MM-DD format.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateDateRange(array $data): void
    {
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;

        if (
            is_string($startDate)
            && is_string($endDate)
            && $this->isValidDate($startDate)
            && $this->isValidDate($endDate)
            && $startDate > $endDate
        ) {
            $this->addError(
                'end_date',
                'End date must be on or after start date.'
            );
        }
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && $date->format('Y-m-d') === $value
            && (
                $errors === false
                || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)
            );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateStatus(array $data): void
    {
        if (!array_key_exists('status', $data) || $data['status'] === null || $data['status'] === '') {
            return;
        }

        $allowed = $this->allowedStatuses ?? self::ALLOWED_STATUSES;

        if (
            !is_string($data['status'])
            || !in_array($data['status'], $allowed, true)
        ) {
            $this->addError('status', 'Status is not supported by this report.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validatePositiveInteger(array $data, string $field): void
    {
        if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
            return;
        }

        $value = filter_var($data[$field], FILTER_VALIDATE_INT);

        if ($value === false || $value < 1) {
            $this->addError($field, 'This field must be a positive integer.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateBoolean(array $data, string $field): void
    {
        if (!array_key_exists($field, $data)) {
            return;
        }

        $value = $data[$field];

        if (
            !in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false'], true)
        ) {
            $this->addError($field, 'This field must be a boolean.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validatePagination(array $data): void
    {
        foreach (['page' => 1, 'limit' => 100] as $field => $maximum) {
            if (
                !array_key_exists($field, $data)
                || $data[$field] === null
                || $data[$field] === ''
            ) {
                continue;
            }

            $value = filter_var($data[$field], FILTER_VALIDATE_INT);

            if ($value === false || $value < 1 || ($field === 'limit' && $value > $maximum)) {
                $message = $field === 'limit'
                    ? 'Limit must be between 1 and 100.'
                    : 'Page must be a positive integer.';

                $this->addError($field, $message);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateSorting(array $data): void
    {
        $sortBy = $data['sort_by'] ?? null;
        $direction = $data['sort_direction'] ?? 'desc';

        if ($sortBy !== null && $sortBy !== '') {
            $allowedColumns = $this->allowedSortColumns ?? self::DEFAULT_SORT_COLUMNS;

            if (
                !is_string($sortBy)
                || !in_array($sortBy, $allowedColumns, true)
            ) {
                $this->addError('sort_by', 'Sort column is not supported by this report.');
            }
        }

        if (
            !is_string($direction)
            || !in_array(strtolower($direction), ['asc', 'desc'], true)
        ) {
            $this->addError('sort_direction', 'Sort direction must be asc or desc.');
        }
    }
}