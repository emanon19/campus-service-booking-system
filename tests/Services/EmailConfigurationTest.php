<?php

declare(strict_types=1);

use App\Services\LogMailer;
use App\Services\MailerFactory;
use App\Services\SmtpMailer;

require_once dirname(__DIR__) . '/bootstrap.php';

function expectEmailConfiguration(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * @param array<string, mixed> $config Mailer configuration.
 */
function expectInvalidEmailConfiguration(
    array $config,
    string $message,
): void {
    try {
        MailerFactory::create($config);
    } catch (InvalidArgumentException) {
        return;
    }

    throw new RuntimeException($message);
}

$defaultMailer = MailerFactory::create([]);

expectEmailConfiguration(
    $defaultMailer instanceof LogMailer,
    'Missing configuration must default to safe log mode.',
);

$testModeMailer = MailerFactory::create([
    'mailer' => 'smtp',
    'test_mode' => true,
]);

expectEmailConfiguration(
    $testModeMailer instanceof LogMailer,
    'Test mode must prevent real SMTP delivery.',
);

$logModeMailer = MailerFactory::create([
    'mailer' => 'log',
    'test_mode' => false,
]);

expectEmailConfiguration(
    $logModeMailer instanceof LogMailer,
    'Explicit log mode must not use SMTP.',
);

expectInvalidEmailConfiguration(
    [
        'mailer' => 'smtp',
        'test_mode' => false,
        'host' => '',
        'port' => 587,
        'encryption' => 'tls',
        'from' => ['address' => 'noreply@example.com'],
    ],
    'SMTP mode must reject a missing host.',
);

expectInvalidEmailConfiguration(
    [
        'mailer' => 'smtp',
        'test_mode' => false,
        'host' => 'smtp.example.com',
        'port' => 70000,
        'encryption' => 'tls',
        'from' => ['address' => 'noreply@example.com'],
    ],
    'SMTP mode must reject an invalid port.',
);

expectInvalidEmailConfiguration(
    [
        'mailer' => 'smtp',
        'test_mode' => false,
        'host' => 'smtp.example.com',
        'port' => 587,
        'encryption' => 'invalid',
        'from' => ['address' => 'noreply@example.com'],
    ],
    'SMTP mode must reject unsupported encryption.',
);

expectInvalidEmailConfiguration(
    [
        'mailer' => 'smtp',
        'test_mode' => false,
        'host' => 'smtp.example.com',
        'port' => 587,
        'encryption' => 'tls',
        'from' => ['address' => 'invalid-address'],
    ],
    'SMTP mode must reject an invalid sender address.',
);

$validSmtpMailer = MailerFactory::create([
    'mailer' => 'smtp',
    'test_mode' => false,
    'host' => 'smtp.example.com',
    'port' => 587,
    'username' => 'smtp-user',
    'password' => 'smtp-password',
    'encryption' => 'tls',
    'timeout' => 10,
    'from' => [
        'address' => 'noreply@example.com',
        'name' => 'Campus Service Booking System',
    ],
]);

expectEmailConfiguration(
    $validSmtpMailer instanceof SmtpMailer,
    'Valid explicit SMTP configuration must create an SMTP mailer.',
);

try {
    MailerFactory::create([
        'mailer' => 'unsupported',
        'test_mode' => false,
    ]);

    throw new RuntimeException(
        'Unsupported mailer drivers must be rejected.'
    );
} catch (InvalidArgumentException) {
    // Expected: unsupported transport is rejected.
}

echo "PASS: Missing configuration defaults to log mode.\n";
echo "PASS: Test mode prevents SMTP delivery.\n";
echo "PASS: Explicit log mode uses the log transport.\n";
echo "PASS: Invalid SMTP configuration is rejected.\n";
echo "PASS: Valid SMTP configuration creates the SMTP mailer.\n";
echo "PASS: Unsupported mailer drivers are rejected.\n";