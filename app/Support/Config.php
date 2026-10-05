<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class Config
{
    private static array $items = [];

    private static bool $loaded = false;

    /**
     * Get a configuration value using dot notation.
     *
     * Examples:
     * Config::get('app.name');
     * Config::get('database.host');
     * Config::get('policies.booking.max_peak_bookings_per_user_per_week');
     */
    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        self::load();

        if ($key === '') {
            return $default;
        }

        $segments = explode('.', $key);
        $value = self::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Check whether a configuration key exists.
     */
    public static function has(string $key): bool
    {
        self::load();

        if ($key === '') {
            return false;
        }

        $segments = explode('.', $key);
        $value = self::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return false;
            }

            $value = $value[$segment];
        }

        return true;
    }

    /**
     * Get a configuration value as a string.
     */
    public static function string(
        string $key,
        string $default = ''
    ): string {
        $value = self::get($key, $default);

        if (is_string($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return $default;
    }

    /**
     * Get a configuration value as an integer.
     */
    public static function integer(
        string $key,
        int $default = 0
    ): int {
        $value = self::get($key, $default);

        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return $default;
    }

    /**
     * Get a configuration value as a boolean.
     */
    public static function boolean(
        string $key,
        bool $default = false
    ): bool {
        $value = self::get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var(
            $value,
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE
        );

        return $parsed ?? $default;
    }

    /**
     * Get a configuration value as an array.
     */
    public static function array(
        string $key,
        array $default = []
    ): array {
        $value = self::get($key, $default);

        return is_array($value)
            ? $value
            : $default;
    }

    /**
     * Load all configuration files.
     */
    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }

        $configDirectory = dirname(__DIR__, 2) . '/config';

        if (!is_dir($configDirectory)) {
            throw new RuntimeException(
                'Configuration directory does not exist.'
            );
        }

        $files = glob(
            $configDirectory . '/*.php'
        );

        if ($files === false) {
            throw new RuntimeException(
                'Unable to read configuration directory.'
            );
        }

        foreach ($files as $file) {
            $name = pathinfo(
                $file,
                PATHINFO_FILENAME
            );

            $configuration = require $file;

            if (!is_array($configuration)) {
                throw new RuntimeException(
                    sprintf(
                        'Configuration file "%s" must return an array.',
                        basename($file)
                    )
                );
            }

            self::$items[$name] = $configuration;
        }

        self::$loaded = true;
    }

    /**
     * Reset the configuration cache.
     *
     * Primarily useful for tests.
     */
    public static function clearCache(): void
    {
        self::$items = [];
        self::$loaded = false;
    }
}