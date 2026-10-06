<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started) {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;

            return;
        }

        $name = $_ENV['SESSION_NAME'] ?? 'campus_booking_session';
        $lifetime = (int) ($_ENV['SESSION_LIFETIME'] ?? 120);
        $secure = filter_var(
            $_ENV['SESSION_SECURE'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');

        if ($lifetime > 0) {
            ini_set(
                'session.gc_maxlifetime',
                (string) ($lifetime * 60)
            );
        }

        session_name($name);

        session_start();

        self::$started = true;
    }

    public static function isStarted(): bool
    {
        return self::$started
            && session_status() === PHP_SESSION_ACTIVE;
    }

    public static function put(
        string $key,
        mixed $value
    ): void {
        self::start();

        $_SESSION[$key] = $value;
    }

    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        self::start();

        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();

        return array_key_exists($key, $_SESSION);
    }

    public static function forget(string $key): void
    {
        self::start();

        unset($_SESSION[$key]);
    }

    public static function pull(
        string $key,
        mixed $default = null
    ): mixed {
        self::start();

        $value = $_SESSION[$key] ?? $default;

        unset($_SESSION[$key]);

        return $value;
    }

    public static function all(): array
    {
        self::start();

        return $_SESSION;
    }

    public static function clear(): void
    {
        self::start();

        $_SESSION = [];
    }

    public static function regenerate(
        bool $deleteOldSession = true
    ): void {
        self::start();

        session_regenerate_id($deleteOldSession);
    }

    public static function id(): string
    {
        self::start();

        return session_id();
    }

    public static function flash(
        string $key,
        mixed $value
    ): void {
        self::put(
            '_flash.' . $key,
            $value
        );
    }

    public static function getFlash(
        string $key,
        mixed $default = null
    ): mixed {
        return self::pull(
            '_flash.' . $key,
            $default
        );
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::$started = false;

            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();

        self::$started = false;
    }
}