<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/tests/bootstrap.php';

use App\Services\MailerFactory;
use App\Support\Config;
use App\Support\EmailMessage;

$mailer = MailerFactory::create(Config::array('mail'));

$message = new EmailMessage(
    recipientEmail: 'YOUR_PERSONAL_EMAIL@example.com',
    subject: 'Campus Booking SMTP Test',
    emailType: 'test.smtp',
    htmlBody: '<p>If you received this, email delivery works.</p>',
    textBody: 'If you received this, email delivery works.',
);

$result = $mailer->send($message);

if (!$result->isSuccessful()) {
    fwrite(
        STDERR,
        sprintf(
            "FAIL: %s — %s\n",
            $result->errorCode ?? 'UNKNOWN',
            $result->errorMessage ?? 'No details available.',
        ),
    );
    exit(1);
}

echo "PASS: Mail transport accepted the test email.\n";