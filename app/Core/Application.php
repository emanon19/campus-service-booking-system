<?php

declare(strict_types=1);

namespace App\Core;

final class Application
{
    private static ?self $instance = null;

    private bool $booted = false;

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->loadEnvironment();
        $this->configureTimezone();
        $this->booted = true;
    }

    private function loadEnvironment(): void
    {
        $envFile = dirname(__DIR__, 2) . '/.env';

        if (!is_file($envFile)) {
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $separatorPosition = strpos($line, '=');

            if ($separatorPosition === false) {
                continue;
            }

            $name = trim(substr($line, 0, $separatorPosition));
            $value = trim(substr($line, $separatorPosition + 1));

            if ($name === '') {
                continue;
            }

            $value = $this->normalizeEnvironmentValue($value);

            if (!isset($_ENV[$name])) {
                $_ENV[$name] = $value;
            }

            if (!isset($_SERVER[$name])) {
                $_SERVER[$name] = $value;
            }

            if (getenv($name) === false) {
                putenv($name . '=' . $value);
            }
        }
    }

    private function normalizeEnvironmentValue(string $value): string
    {
        if (
            strlen($value) >= 2
            && (
                ($value[0] === '"' && $value[strlen($value) - 1] === '"')
                || ($value[0] === "'" && $value[strlen($value) - 1] === "'")
            )
        ) {
            return substr($value, 1, -1);
        }

        return $value;
    }

    private function configureTimezone(): void
    {
        $timezone = $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh';

        date_default_timezone_set($timezone);
    }
}