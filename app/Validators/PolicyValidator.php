<?php

declare(strict_types=1);

namespace App\Validators;

final class PolicyValidator extends AbstractValidator
{
    protected function validateData(array $data): void
    {
        $this->required(
            $data,
            'policy_key',
            'Policy key is required.'
        );

        $this->string(
            $data,
            'policy_key',
            100
        );

        $this->required(
            $data,
            'policy_value',
            'Policy value is required.'
        );

        $this->string(
            $data,
            'policy_value',
            255
        );

        $this->string(
            $data,
            'description'
        );

        $this->boolean(
            $data,
            'is_active'
        );
    }
}