<?php

declare(strict_types=1);

namespace App\Validators;

use DateTimeImmutable;

final class AvailabilityValidator extends AbstractValidator
{
    private const DATE_FORMAT = 'Y-m-d';

    protected function validateData(array $data): void
    {
        $this->required(
            $data,
            'resource_id',
            'Resource ID is required.'
        );

        $this->required(
            $data,
            'time_slot_id',
            'Time slot ID is required.'
        );

        $this->required(
            $data,
            'booking_date',
            'Booking date is required.'
        );

        $this->validateId($data, 'resource_id', 'Resource ID');
        $this->validateId($data, 'time_slot_id', 'Time slot ID');
        $this->validateDate($data);
    }

    /**
     * @param array<string, mixed> $data Validation data.
     * @param string $field Field name.
     * @param string $label Field label.
     */
    private function validateId(
        array $data,
        string $field,
        string $label
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        $this->integer($data, $field);

        if (
            filter_var(
                $data[$field],
                FILTER_VALIDATE_INT
            ) !== false
            && (int) $data[$field] <= 0
        ) {
            $this->addError(
                $field,
                "{$label} must be greater than zero."
            );
        }
    }

    /**
     * @param array<string, mixed> $data Validation data.
     */
    private function validateDate(array $data): void
    {
        if (!$this->hasValue($data, 'booking_date')) {
            return;
        }

        if (!is_string($data['booking_date'])) {
            $this->addError(
                'booking_date',
                'Booking date must be a valid date.'
            );

            return;
        }

        $value = trim($data['booking_date']);

        $date = DateTimeImmutable::createFromFormat(
            '!' . self::DATE_FORMAT,
            $value
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $date->format(self::DATE_FORMAT) !== $value
        ) {
            $this->addError(
                'booking_date',
                'Booking date must use the YYYY-MM-DD format.'
            );
        }
    }
}