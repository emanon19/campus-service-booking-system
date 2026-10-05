<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Campus Service Booking System',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var(
        $_ENV['APP_DEBUG'] ?? false,
        FILTER_VALIDATE_BOOL
    ),
    'url' => rtrim(
        $_ENV['APP_URL'] ?? 'http://localhost',
        '/'
    ),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
];