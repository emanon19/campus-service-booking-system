<?php

declare(strict_types=1);

use App\Core\Session;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function check(
    bool $condition,
    string $message
): void {
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

try {
    /*
     * Use an isolated session configuration for the test.
     */
    $_ENV['SESSION_NAME'] =
        'campus_booking_security_test';

    $_ENV['SESSION_LIFETIME'] = '120';

    $_ENV['SESSION_SECURE'] = 'false';

    Session::start();

    check(
        session_status()
            === PHP_SESSION_ACTIVE,
        'Session starts successfully.'
    );

    check(
        ini_get('session.use_only_cookies')
            === '1',
        'Session uses cookies only.'
    );

    check(
        ini_get('session.use_strict_mode')
            === '1',
        'Session strict mode is enabled.'
    );

    check(
        ini_get('session.use_trans_sid')
            === '0',
        'URL-based session IDs are disabled.'
    );

    check(
        ini_get('session.cookie_httponly')
            === '1',
        'Session cookie is HttpOnly.'
    );

    check(
        ini_get('session.cookie_secure')
            === '0',
        'Local session cookie does not require HTTPS.'
    );

    check(
        strtolower(
            (string) ini_get(
                'session.cookie_samesite'
            )
        ) === 'lax',
        'Session cookie uses SameSite=Lax.'
    );

    $originalSessionId = Session::id();

    Session::put(
        'auth.user_id',
        123
    );

    Session::regenerate();

    $newSessionId = Session::id();

    check(
        $originalSessionId !== $newSessionId,
        'Session ID changes after regeneration.'
    );

    check(
        Session::get('auth.user_id') === 123,
        'Authenticated session data survives regeneration.'
    );

    Session::destroy();

    check(
        session_status()
            === PHP_SESSION_NONE,
        'Session is destroyed successfully.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.19 Authentication Security tests passed."
        . PHP_EOL;
} catch (Throwable $exception) {
    Session::destroy();

    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}