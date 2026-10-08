<?php

declare(strict_types=1);

namespace App\Validators;

use DateTimeImmutable;

final class TimeSlotValidator extends AbstractValidator
{
    private const DATE_FORMAT = 'Y-m-d';

    private const TIME_FORMAT = 'H:i:s';

    protected function validateData(array $data): void
    {
        $this->required(
            $data,
            'slot_date',
            'Slot date is required.'
        );

        $this->required(
            $data,
            'start_time',
            'Start time is required.'
        );

        $this->required(
            $data,
            'end_time',
            'End time is required.'
        );

        $this->required(
            $data,
            'is_peak',
            'Peak status is required.'
        );

        $this->required(
            $data,
            'is_active',
            'Active status is required.'
        );

        $this->validateDate($data);
        $this->validateTime($data, 'start_time');
        $this->validateTime($data, 'end_time');
        $this->validateTimeRange($data);

        $this->boolean(
            $data,
            'is_peak'
        );

        $this->boolean(
            $data,
            'is_active'
        );
    }

    private function validateDate(array $data): void
    {
        if (!$this->hasValue($data, 'slot_date')) {
            return;
        }

        if (!is_string($data['slot_date'])) {
            $this->addError(
                'slot_date',
                'Slot date must be a valid date.'
            );

            return;
        }

        $value = trim($data['slot_date']);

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
                'slot_date',
                'Slot date must use the YYYY-MM-DD format.'
            );
        }
    }

    private function validateTime(
        array $data,
        string $field
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        if (!is_string($data[$field])) {
            $this->addError(
                $field,
                'This field must be a valid time.'
            );

            return;
        }

        $value = trim($data[$field]);

        $time = DateTimeImmutable::createFromFormat(
            '!' . self::TIME_FORMAT,
            $value
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $time === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $time->format(self::TIME_FORMAT) !== $value
        ) {
            $this->addError(
                $field,
                'This field must use the HH:MM:SS format.'
            );
        }
    }

    private function validateTimeRange(array $data): void
    {
        if (
            !$this->hasValue($data, 'start_time')
            || !$this->hasValue($data, 'end_time')
            || !is_string($data['start_time'])
            || !is_string($data['end_time'])
        ) {
            return;
        }

        $startValue = trim($data['start_time']);
        $endValue = trim($data['end_time']);

        $start = DateTimeImmutable::createFromFormat(
            '!' . self::TIME_FORMAT,
            $startValue
        );

        $startErrors = DateTimeImmutable::getLastErrors();

        $end = DateTimeImmutable::createFromFormat(
            '!' . self::TIME_FORMAT,
            $endValue
        );

        $endErrors = DateTimeImmutable::getLastErrors();

        if (
            $start === false
            || $end === false
            || (
                $startErrors !== false
                && (
                    $startErrors['warning_count'] > 0
                    || $startErrors['error_count'] > 0
                )
            )
            || (
                $endErrors !== false
                && (
                    $endErrors['warning_count'] > 0
                    || $endErrors['error_count'] > 0
                )
            )
        ) {
            return;
        }

        if ($start >= $end) {
            $this->addError(
                'end_time',
                'End time must be later than start time.'
            );
        }
    }
}