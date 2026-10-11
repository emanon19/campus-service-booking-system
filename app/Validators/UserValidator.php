<?php

declare(strict_types=1);

namespace App\Validators;

final class UserValidator extends AbstractValidator
{
    private string $operation = 'create';

    /**
     * Validate fields required to create a user.
     *
     * @param array<string, mixed> $data User creation data.
     */
    public function validateCreate(array $data): void
    {
        $this->operation = 'create';
        $this->validate($data);
    }

    /**
     * Validate only the editable fields supplied for an update.
     *
     * @param array<string, mixed> $data Partial user profile data.
     */
    public function validateUpdate(array $data): void
    {
        $this->operation = 'update';
        $this->validate($data);
    }

    /**
     * @param array<string, mixed> $data Input to validate.
     */
    protected function validateData(array $data): void
    {
        $isCreate = $this->operation === 'create';

        $allowed = $isCreate
            ? ['username', 'email', 'full_name', 'phone', 'password', 'is_active']
            : ['username', 'email', 'full_name', 'phone'];

        foreach ($data as $field => $_value) {
            if (!is_string($field) || !in_array($field, $allowed, true)) {
                $this->addError((string) $field, 'This field is not allowed.');
            }
        }

        foreach (['username', 'email', 'full_name'] as $field) {
            if ($isCreate) {
                $this->required($data, $field);
            } elseif (array_key_exists($field, $data) && !$this->hasValue($data, $field)) {
                $this->addError($field, 'This field cannot be blank.');
            }

            $this->string($data, $field, $field === 'email' ? 254 : 255);
        }

        if ($this->hasValue($data, 'username') && is_string($data['username'])) {
            $username = trim($data['username']);

            if (mb_strlen($username) < 3) {
                $this->addError('username', 'Username must contain at least 3 characters.');
            }

            if (!preg_match('/\A[a-zA-Z0-9_.-]+\z/', $username)) {
                $this->addError(
                    'username',
                    'Username may contain only letters, numbers, dots, underscores, and hyphens.'
                );
            }
        }

        if ($this->hasValue($data, 'email') && is_string($data['email'])) {
            if (filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL) === false) {
                $this->addError('email', 'Enter a valid email address.');
            }
        }

        if ($this->hasValue($data, 'full_name') && is_string($data['full_name'])) {
            if (trim($data['full_name']) === '') {
                $this->addError('full_name', 'Full name cannot be blank.');
            }
        }

        if (array_key_exists('phone', $data) && $data['phone'] !== null && $data['phone'] !== '') {
            $this->string($data, 'phone', 30);
        } elseif (array_key_exists('phone', $data) && !is_string($data['phone']) && $data['phone'] !== null) {
            $this->addError('phone', 'This field must be a string or null.');
        }

        if (!$isCreate) {
            return;
        }

        $this->required($data, 'password');

        if ($this->hasValue($data, 'password')) {
            $this->string($data, 'password');

            if (is_string($data['password']) && strlen($data['password']) < 8) {
                $this->addError('password', 'Password must contain at least 8 characters.');
            }
        }

        if (array_key_exists('is_active', $data)) {
            $this->boolean($data, 'is_active');
        }
    }
}