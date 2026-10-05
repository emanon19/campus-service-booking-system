<?php

declare(strict_types=1);

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

/*
 * Load the application's .env file for CLI tests.
 *
 * We intentionally do not require public/index.php because
 * that file is an HTTP entry point and dispatches routes.
 */
$envFile = $root . '/.env';

if (!is_file($envFile)) {
    throw new RuntimeException(
        'Test bootstrap could not find the .env file.'
    );
}

$environment = parse_ini_file(
    $envFile,
    false,
    INI_SCANNER_RAW
);

if ($environment === false) {
    throw new RuntimeException(
        'Test bootstrap could not parse the .env file.'
    );
}

foreach ($environment as $key => $value) {
    if (!is_string($key)) {
        continue;
    }

    if ($value === null) {
        $value = '';
    }

    if (!is_string($value)) {
        $value = (string) $value;
    }

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;

    putenv($key . '=' . $value);
}