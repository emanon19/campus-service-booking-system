<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class MailerFactory
{
    /**
     * Create a mailer from the mail configuration.
     *
     * Test mode always selects the non-delivering log transport.
     *
     * @param array<string, mixed> $config Mail configuration.
     */
    public static function create(array $config): MailerInterface
    {
        $testMode = filter_var(
            $config['test_mode'] ?? true,
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        );

        if ($testMode !== false) {
            return new LogMailer();
        }

        $driver = strtolower(
            trim((string) ($config['mailer'] ?? 'log'))
        );

        if ($driver === 'log') {
            return new LogMailer();
        }

        if ($driver !== 'smtp') {
            throw new InvalidArgumentException(
                sprintf('Unsupported mailer driver "%s".', $driver)
            );
        }

        return new SmtpMailer($config);
    }
}