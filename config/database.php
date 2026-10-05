<?php

declare(strict_types=1);

return [
    'driver' => $_ENV['DB_CONNECTION'] ?? 'pgsql',

    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',

    'port' => (int) ($_ENV['DB_PORT'] ?? 5432),

    'database' => $_ENV['DB_DATABASE'] ?? '',

    'username' => $_ENV['DB_USERNAME'] ?? '',

    'password' => $_ENV['DB_PASSWORD'] ?? '',

    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8',

    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
];