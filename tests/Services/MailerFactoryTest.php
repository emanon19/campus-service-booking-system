<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Services\LogMailer;
use App\Services\MailerFactory;
use App\Services\SmtpMailer;
use InvalidArgumentException;

function expectMailerFactory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$defaultMailer = MailerFactory::create([]);

expectMailerFactory(
    $defaultMailer instanceof LogMailer,
    'Default configuration must select safe log mode.'
);

$testModeMailer = MailerFactory::create([
    'mailer' => 'smtp',
    'test_mode' => true,
]);

expectMailerFactory(
    $testModeMailer instanceof LogMailer,
    'Test mode must prevent real SMTP delivery.'
);

$smtpMailer = MailerFactory::create([
    'mailer' => 'smtp',
    'test_mode' => false,
    'host' => 'smtp.example.com',
    'port' => 587,
    'username' => '',
    'password' => '',
    'encryption' => 'tls',
    'from' => [
        'address' => 'noreply@example.com',
        'name' => 'Campus Service Booking System',
    ],
]);

expectMailerFactory(
    $smtpMailer instanceof SmtpMailer,
    'SMTP configuration must select the SMTP transport.'
);

$unsupportedDriverRejected = false;

try {
    MailerFactory::create([
        'mailer' => 'unsupported',
        'test_mode' => false,
    ]);
} catch (InvalidArgumentException) {
    $unsupportedDriverRejected = true;
}

expectMailerFactory(
    $unsupportedDriverRejected,
    'Unsupported mailer drivers must be rejected.'
);

$invalidSmtpConfigRejected = false;

try {
    MailerFactory::create([
        'mailer' => 'smtp',
        'test_mode' => false,
        'host' => '',
        'port' => 587,
        'encryption' => 'tls',
        'from' => ['address' => 'noreply@example.com'],
    ]);
} catch (InvalidArgumentException) {
    $invalidSmtpConfigRejected = true;
}

expectMailerFactory(
    $invalidSmtpConfigRejected,
    'SMTP mode must reject incomplete configuration.'
);

echo "PASS: Safe default and test mode.\n";
echo "PASS: SMTP factory selection.\n";
echo "PASS: Invalid driver and SMTP configuration validation.\n";