<?php

declare(strict_types=1);

$retryAttempts = filter_var(
    $_ENV['MAIL_RETRY_ATTEMPTS'] ?? '3',
    FILTER_VALIDATE_INT
);

$retryDelay = filter_var(
    $_ENV['MAIL_RETRY_DELAY'] ?? '1',
    FILTER_VALIDATE_INT
);

$timeout = filter_var(
    $_ENV['MAIL_TIMEOUT'] ?? '10',
    FILTER_VALIDATE_INT
);

$testMode = filter_var(
    $_ENV['MAIL_TEST_MODE'] ?? 'true',
    FILTER_VALIDATE_BOOL,
    FILTER_NULL_ON_FAILURE
);

return [
    'mailer' => strtolower(
        trim((string) ($_ENV['MAIL_MAILER'] ?? 'log'))
    ),

    'host' => trim((string) ($_ENV['MAIL_HOST'] ?? '')),

    'port' => (int) ($_ENV['MAIL_PORT'] ?? 587),

    'username' => (string) ($_ENV['MAIL_USERNAME'] ?? ''),

    'password' => (string) ($_ENV['MAIL_PASSWORD'] ?? ''),

    'encryption' => strtolower(
        trim((string) ($_ENV['MAIL_ENCRYPTION'] ?? 'tls'))
    ),

    'from' => [
        'address' => trim(
            (string) ($_ENV['MAIL_FROM_ADDRESS'] ?? '')
        ),
        'name' => trim(
            (string) (
                $_ENV['MAIL_FROM_NAME']
                ?? 'Campus Service Booking System'
            )
        ),
    ],

    'timeout' => max(1, $timeout === false ? 10 : $timeout),

    'test_mode' => $testMode ?? true,

    'retry' => [
        'attempts' => max(
            1,
            $retryAttempts === false ? 3 : $retryAttempts
        ),
        'delay_seconds' => max(
            0,
            $retryDelay === false ? 1 : $retryDelay
        ),
    ],
];