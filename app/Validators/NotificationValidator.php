<?php

declare(strict_types=1);

namespace App\Validators;

use App\Support\NotificationType;

final class NotificationValidator extends AbstractValidator
{
    /**
     * Validate notification creation data.
     *
     * @param array<string, mixed> $data Notification creation data.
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
     * Validate notification read-state update data.
     *
     * @param array<string, mixed> $data Read-state update data.
     */
    public function validateMarkAsRead(array $data): void
    {
        $this->errors = [];

        $this->required($data, 'notification_id', 'Notification ID is required.');
        $this->validatePositiveId($data, 'notification_id', 'Notification ID');

        if ($this->hasErrors()) {
            throw new \App\Exceptions\ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    /**
     * Validate notification creation through the standard validator contract.
     *
     * @param array<string, mixed> $data Notification creation data.
     */
    protected function validateData(array $data): void
    {
        $this->validateCreateData($data);
    }

    /**
     * Validate fields accepted when creating a notification.
     *
     * @param array<string, mixed> $data Notification creation data.
     */
    private function validateCreateData(array $data): void
    {
        $this->required($data, 'user_id', 'User ID is required.');
        $this->required($data, 'type', 'Notification type is required.');
        $this->required($data, 'title', 'Notification title is required.');
        $this->required($data, 'message', 'Notification message is required.');

        $this->validatePositiveId($data, 'user_id', 'User ID');

        $this->string($data, 'type', 50);
        $this->string($data, 'title', 255);
        $this->string($data, 'message');

        if (
            $this->hasValue($data, 'type')
            && is_string($data['type'])
            && !NotificationType::isKnown($data['type'])
        ) {
            $this->addError(
                'type',
                'Notification type is invalid.'
            );
        }

        if (
            $this->hasValue($data, 'title')
            && is_string($data['title'])
            && trim($data['title']) === ''
        ) {
            $this->addError(
                'title',
                'Notification title cannot be empty.'
            );
        }

        if (
            $this->hasValue($data, 'message')
            && is_string($data['message'])
            && trim($data['message']) === ''
        ) {
            $this->addError(
                'message',
                'Notification message cannot be empty.'
            );
        }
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

        $this->integer($data, $field);

        if (
            filter_var($data[$field], FILTER_VALIDATE_INT) !== false
            && (int) $data[$field] <= 0
        ) {
            $this->addError(
                $field,
                "{$label} must be greater than zero."
            );
        }
    }
}