<?php

declare(strict_types=1);

namespace App\Validators;

use App\Exceptions\ValidationException;

abstract class AbstractValidator implements ValidatorInterface
{
    protected array $errors = [];

    final public function validate(array $data): void
    {
        $this->errors = [];

        $this->validateData($data);

        if ($this->hasErrors()) {
            throw new ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    abstract protected function validateData(array $data): void;

    protected function addError(
        string $field,
        string $message
    ): void {
        $this->errors[$field][] = $message;
    }

    protected function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    protected function hasValue(
        array $data,
        string $field
    ): bool {
        if (!array_key_exists($field, $data)) {
            return false;
        }

        if ($data[$field] === null) {
            return false;
        }

        if (is_string($data[$field])) {
            return trim($data[$field]) !== '';
        }

        return true;
    }

    protected function required(
        array $data,
        string $field,
        string $message = 'This field is required.'
    ): void {
        if (!$this->hasValue($data, $field)) {
            $this->addError($field, $message);
        }
    }

    protected function string(
        array $data,
        string $field,
        ?int $maxLength = null
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        if (!is_string($data[$field])) {
            $this->addError(
                $field,
                'This field must be a string.'
            );

            return;
        }

        if (
            $maxLength !== null
            && mb_strlen($data[$field]) > $maxLength
        ) {
            $this->addError(
                $field,
                "This field must not exceed {$maxLength} characters."
            );
        }
    }

    protected function integer(
        array $data,
        string $field
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        if (
            filter_var(
                $data[$field],
                FILTER_VALIDATE_INT
            ) === false
        ) {
            $this->addError(
                $field,
                'This field must be an integer.'
            );
        }
    }

    protected function boolean(
        array $data,
        string $field
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        if (!is_bool($data[$field])) {
            $this->addError(
                $field,
                'This field must be a boolean.'
            );
        }
    }

    protected function in(
        array $data,
        string $field,
        array $allowed
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        if (!in_array($data[$field], $allowed, true)) {
            $this->addError(
                $field,
                'This field contains an invalid value.'
            );
        }
    }
}