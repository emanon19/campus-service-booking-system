<?php

declare(strict_types=1);

namespace App\Validators;

final class LocationValidator extends AbstractValidator
{
    protected function validateData(array $data): void
    {
        $this->validateId($data);
        $this->validateName($data);
        $this->validateBuilding($data);
        $this->validateFloor($data);
        $this->validateRoomNumber($data);
        $this->validateDescription($data);
        $this->validateIsActive($data);
    }

    private function validateId(array $data): void
    {
        if (!array_key_exists('id', $data)) {
            return;
        }

        $this->integer($data, 'id');
    }

    private function validateName(array $data): void
    {
        $this->required(
            $data,
            'name',
            'Location name is required.'
        );

        $this->string($data, 'name', 150);
    }

    private function validateBuilding(array $data): void
    {
        if (!array_key_exists('building', $data)) {
            return;
        }

        $this->validateNullableString(
            $data,
            'building',
            150
        );
    }

    private function validateFloor(array $data): void
    {
        if (!array_key_exists('floor', $data)) {
            return;
        }

        $this->validateNullableString(
            $data,
            'floor',
            50
        );
    }

    private function validateRoomNumber(array $data): void
    {
        if (!array_key_exists('room_number', $data)) {
            return;
        }

        $this->validateNullableString(
            $data,
            'room_number',
            50
        );
    }

    private function validateDescription(array $data): void
    {
        if (!array_key_exists('description', $data)) {
            return;
        }

        $this->validateNullableString(
            $data,
            'description'
        );
    }

    private function validateIsActive(array $data): void
    {
        $this->boolean($data, 'is_active');
    }

    private function validateNullableString(
        array $data,
        string $field,
        ?int $maxLength = null
    ): void {
        if ($data[$field] !== null && !is_string($data[$field])) {
            $this->addError(
                $field,
                ucfirst(str_replace('_', ' ', $field))
                . ' must be a string or null.'
            );

            return;
        }

        $this->string($data, $field, $maxLength);
    }
}