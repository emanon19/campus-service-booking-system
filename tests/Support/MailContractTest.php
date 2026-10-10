<?php

declare(strict_types=1);

require_once dirname(__DIR__, 1) . '/bootstrap.php';

use App\Support\EmailMessage;
use App\Support\MailResult;

function expectMailContract(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$message = new EmailMessage(
    recipientEmail: 'student@example.com',
    subject: 'Booking created',
    emailType: 'booking.created',
    htmlBody: '<p>Your booking was created.</p>',
    textBody: 'Your booking was created.',
    userId: 10,
    idempotencyKey: 'booking.created:42',
);

expectMailContract(
    $message->recipientEmail === 'student@example.com',
    'Recipient must be preserved.'
);

expectMailContract(
    $message->emailType === 'booking.created',
    'Email type must be preserved.'
);

expectMailContract(
    $message->idempotencyKey === 'booking.created:42',
    'Idempotency key must be preserved.'
);

$success = MailResult::success('provider-message-1');

expectMailContract(
    $success->isSuccessful()
        && $success->messageId === 'provider-message-1'
        && !$success->retryable,
    'Successful result must expose success without retry.'
);

$failure = MailResult::failure(
    'SMTP_TEMPORARY_FAILURE',
    'Temporary mail transport failure.',
    true,
);

expectMailContract(
    !$failure->isSuccessful()
        && $failure->errorCode === 'SMTP_TEMPORARY_FAILURE'
        && $failure->retryable,
    'Retryable failure result must expose its status.'
);

$invalidRecipientRejected = false;

try {
    new EmailMessage(
        recipientEmail: 'not-an-email',
        subject: 'Booking created',
        emailType: 'booking.created',
        htmlBody: '<p>Test</p>',
        textBody: 'Test',
    );
} catch (InvalidArgumentException) {
    $invalidRecipientRejected = true;
}

expectMailContract(
    $invalidRecipientRejected,
    'Invalid recipient must be rejected.'
);

$invalidTypeRejected = false;

try {
    new EmailMessage(
        recipientEmail: 'student@example.com',
        subject: 'Booking created',
        emailType: 'Booking Created',
        htmlBody: '<p>Test</p>',
        textBody: 'Test',
    );
} catch (InvalidArgumentException) {
    $invalidTypeRejected = true;
}

expectMailContract(
    $invalidTypeRejected,
    'Invalid email type must be rejected.'
);

echo "PASS: Email message contract.\n";
echo "PASS: Successful and failed mail results.\n";
echo "PASS: Invalid recipient and email type validation.\n";