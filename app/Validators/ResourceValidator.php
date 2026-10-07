<?php

declare(strict_types=1);

namespace App\Validators;

final class ResourceValidator extends AbstractValidator
{
    private const ALLOWED_STATUSES = [
        'available',
        'maintenance',
        'inactive',
    ];

    protected function validateData(array $data): void
    {
        $this->validateId($data);
        $this->validateResourceTypeId($data);
        $this->validateLocationId($data);
        $this->validateName($data);
        $this->validateCode($data);
        $this->validateDescription($data);
        $this->validateCapacity($data);
        $this->validateStatus($data);
        $this->validateIsActive($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateId(array $data): void
    {
        if (!array_key_exists('id', $data)) {
            return;
        }

        $this->integer($data, 'id');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateResourceTypeId(array $data): void
    {
        $this->required(
            $data,
            'resource_type_id',
            'Resource type is required.'
        );

        $this->integer($data, 'resource_type_id');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateLocationId(array $data): void
    {
        $this->required(
            $data,
            'location_id',
            'Location is required.'
        );

        $this->integer($data, 'location_id');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateName(array $data): void
    {
        $this->required(
            $data,
            'name',
            'Resource name is required.'
        );

        $this->string($data, 'name', 150);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateCode(array $data): void
    {
        $this->required(
            $data,
            'code',
            'Resource code is required.'
        );

        $this->string($data, 'code', 50);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateDescription(array $data): void
    {
        if (!array_key_exists('description', $data)) {
            return;
        }

        if (
            $data['description'] !== null
            && !is_string($data['description'])
        ) {
            $this->addError(
                'description',
                'Description must be a string or null.'
            );

            return;
        }

        $this->string($data, 'description');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateCapacity(array $data): void
    {
        if (
            !array_key_exists('capacity', $data)
            || $data['capacity'] === null
        ) {
            return;
        }

        $this->integer($data, 'capacity');

        if (
            filter_var(
                $data['capacity'],
                FILTER_VALIDATE_INT
            ) !== false
            && (int) $data['capacity'] <= 0
        ) {
            $this->addError(
                'capacity',
                'Capacity must be greater than zero.'
            );
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateStatus(array $data): void
    {
        $this->required(
            $data,
            'status',
            'Resource status is required.'
        );

        $this->in(
            $data,
            'status',
            self::ALLOWED_STATUSES
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateIsActive(array $data): void
    {
        $this->boolean($data, 'is_active');
    }
}