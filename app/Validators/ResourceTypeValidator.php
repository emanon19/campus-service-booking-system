<?php

declare(strict_types=1);

namespace App\Validators;

final class ResourceTypeValidator extends AbstractValidator
{
    protected function validateData(array $data): void
    {
        $this->validateId($data);
        $this->validateName($data);
        $this->validateDescription($data);
        $this->validateRequiresApproval($data);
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
            'Resource type name is required.'
        );

        $this->string($data, 'name', 100);
    }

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

    private function validateRequiresApproval(array $data): void
    {
        $this->boolean($data, 'requires_approval');
    }

    private function validateIsActive(array $data): void
    {
        $this->boolean($data, 'is_active');
    }
}