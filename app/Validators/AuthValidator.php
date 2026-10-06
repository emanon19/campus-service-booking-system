<?php

declare(strict_types=1);

namespace App\Validators;

final class AuthValidator
{
    /**
     * Validate login credentials.
     *
     * @param array<string, mixed> $input Login input data.
     * @return array<string, string> Validation errors keyed by field name.
     */
    public function validateLogin(array $input): array
    {
        $errors = [];

        $email = $input['email'] ?? null;
        $password = $input['password'] ?? null;

        if (
            !is_string($email)
            || trim($email) === ''
        ) {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email must be a valid email address.';
        }

        if (
            !is_string($password)
            || $password === ''
        ) {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        return $errors;
    }
}