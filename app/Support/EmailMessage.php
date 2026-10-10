<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final readonly class EmailMessage
{
    /**
     * @param string $recipientEmail Recipient email address.
     * @param string $subject Email subject.
     * @param string $emailType Stable event/template identifier.
     * @param string $htmlBody Rendered HTML body.
     * @param string $textBody Plain-text alternative.
     * @param int|null $userId Associated application user ID.
     * @param string|null $idempotencyKey Stable key for duplicate prevention.
     */
    public function __construct(
        public string $recipientEmail,
        public string $subject,
        public string $emailType,
        public string $htmlBody,
        public string $textBody,
        public ?int $userId = null,
        public ?string $idempotencyKey = null,
    ) {
        if (
            filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false
            || strlen($recipientEmail) > 255
        ) {
            throw new InvalidArgumentException(
                'A valid recipient email address is required.'
            );
        }

        if (trim($subject) === '' || mb_strlen($subject) > 255) {
            throw new InvalidArgumentException(
                'Email subject must contain between 1 and 255 characters.'
            );
        }

        if (
            trim($emailType) === ''
            || preg_match('/^[a-z][a-z0-9_.-]*$/', $emailType) !== 1
        ) {
            throw new InvalidArgumentException(
                'Email type must be a stable lowercase identifier.'
            );
        }

        if ($userId !== null && $userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be a positive integer.'
            );
        }

        if (
            $idempotencyKey !== null
            && trim($idempotencyKey) === ''
        ) {
            throw new InvalidArgumentException(
                'Idempotency key cannot be empty when provided.'
            );
        }
    }
}