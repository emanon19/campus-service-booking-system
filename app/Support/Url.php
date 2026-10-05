<?php

declare(strict_types=1);

namespace App\Support;

final class Url
{
    /**
     * Return the application's base URL.
     *
     * Example:
     * http://localhost/ins3064/finalterm/campus-booking/public
     */
    public static function base(): string
    {
        $url = $_ENV['APP_URL'] ?? 'http://localhost';

        return rtrim(
            (string) $url,
            '/'
        );
    }

    /**
     * Generate a URL relative to the application base URL.
     *
     * Example:
     * Url::to('/login')
     *
     * => http://localhost/.../public/login
     */
    public static function to(string $path = ''): string
    {
        $baseUrl = self::base();

        if ($path === '') {
            return $baseUrl;
        }

        if (
            filter_var($path, FILTER_VALIDATE_URL) !== false
        ) {
            return $path;
        }

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * Generate an asset URL.
     *
     * Example:
     * Url::asset('css/app.css')
     *
     * => http://localhost/.../public/assets/css/app.css
     */
    public static function asset(string $path): string
    {
        return self::to(
            '/assets/' . ltrim($path, '/')
        );
    }

    /**
     * Generate an API URL.
     *
     * Example:
     * Url::api('/auth/me')
     *
     * => http://localhost/.../public/api/auth/me
     */
    public static function api(string $path = ''): string
    {
        return self::to(
            '/api/' . ltrim($path, '/')
        );
    }

    /**
     * Generate a URL with query parameters.
     *
     * Example:
     * Url::query('/resources', ['page' => 2])
     */
    public static function query(
        string $path,
        array $parameters = []
    ): string {
        $url = self::to($path);

        if ($parameters === []) {
            return $url;
        }

        $query = http_build_query(
            $parameters,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        return $url . '?' . $query;
    }

    /**
     * Return the current application request URL.
     */
    public static function current(): string
    {
        $scheme = self::scheme();
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        return $scheme . '://' . $host . $uri;
    }

    /**
     * Return the current request path.
     */
    public static function currentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        $path = parse_url(
            $uri,
            PHP_URL_PATH
        );

        return is_string($path) && $path !== ''
            ? $path
            : '/';
    }

    /**
     * Determine the current request scheme.
     */
    private static function scheme(): string
    {
        if (
            isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
        ) {
            return 'https';
        }

        return 'http';
    }
}