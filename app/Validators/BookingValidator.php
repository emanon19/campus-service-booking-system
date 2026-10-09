<?php

declare(strict_types=1);

namespace App\Validators;

use DateTimeImmutable;

final class BookingValidator extends AbstractValidator
{
    private const DATE_FORMAT = 'Y-m-d';

    /**
     * Validate booking creation data.
     *
     * @param array<string, mixed> $data Booking creation data.
     */
    public function validateCreate(array $data): void
    {
        $this->errors = [];

        $this->validateCreateData($data);

        if ($this->hasErrors()) {
            throw new \App\Exceptions\ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    /**
     * Validate booking update data.
     *
     * @param array<string, mixed> $data Booking update data.
     */
    public function validateUpdate(array $data): void
    {
        $this->errors = [];

        $this->validateUpdateData($data);

        if ($this->hasErrors()) {
            throw new \App\Exceptions\ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    /**
     * Validate booking cancellation data.
     *
     * @param array<string, mixed> $data Booking cancellation data.
     */
    public function validateCancel(array $data): void
    {
        $this->errors = [];

        $this->validateCancelData($data);

        if ($this->hasErrors()) {
            throw new \App\Exceptions\ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    /**
     * Validate booking creation data through the standard validator contract.
     *
     * @param array<string, mixed> $data Booking creation data.
     */
    protected function validateData(array $data): void
    {
        $this->validateCreateData($data);
    }

    /**
     * Validate booking creation fields.
     *
     * @param array<string, mixed> $data Booking creation data.
     */
    private function validateCreateData(array $data): void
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

        $this->required(
            $data,
            'purpose',
            'Booking purpose is required.'
        );

        $this->validatePositiveId(
            $data,
            'resource_id',
            'Resource ID'
        );

        $this->validatePositiveId(
            $data,
            'time_slot_id',
            'Time slot ID'
        );

        $this->validateDate($data);

        $this->string(
            $data,
            'purpose'
        );
    }

    /**
     * Validate booking update fields.
     *
     * @param array<string, mixed> $data Booking update data.
     */
    private function validateUpdateData(array $data): void
    {
        $this->required(
            $data,
            'booking_id',
            'Booking ID is required.'
        );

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

        $this->required(
            $data,
            'purpose',
            'Booking purpose is required.'
        );

        $this->validatePositiveId(
            $data,
            'booking_id',
            'Booking ID'
        );

        $this->validatePositiveId(
            $data,
            'resource_id',
            'Resource ID'
        );

        $this->validatePositiveId(
            $data,
            'time_slot_id',
            'Time slot ID'
        );

        $this->validateDate($data);

        $this->string(
            $data,
            'purpose'
        );
    }

    /**
     * Validate booking cancellation fields.
     *
     * @param array<string, mixed> $data Booking cancellation data.
     */
    private function validateCancelData(array $data): void
    {
        $this->required(
            $data,
            'booking_id',
            'Booking ID is required.'
        );

        $this->validatePositiveId(
            $data,
            'booking_id',
            'Booking ID'
        );
    }

    /**
     * Validate a positive integer identifier.
     *
     * @param array<string, mixed> $data Validation data.
     * @param string $field Field name.
     * @param string $label Field label.
     */
    private function validatePositiveId(
        array $data,
        string $field,
        string $label
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        $this->integer(
            $data,
            $field
        );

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
     * Validate booking date format and calendar validity.
     *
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