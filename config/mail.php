<?php

declare(strict_types=1);

return [
    'mailer' => $_ENV['MAIL_MAILER'] ?? 'log',

    'host' => $_ENV['MAIL_HOST'] ?? '',

    'port' => (int) ($_ENV['MAIL_PORT'] ?? 587),

    'username' => $_ENV['MAIL_USERNAME'] ?? '',

    'password' => $_ENV['MAIL_PASSWORD'] ?? '',

    'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',

    'from' => [
        'address' => $_ENV['MAIL_FROM_ADDRESS'] ?? '',
        'name' => $_ENV['MAIL_FROM_NAME'] ?? 'Campus Service Booking System',
    ],
];