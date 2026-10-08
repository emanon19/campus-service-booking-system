<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;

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
     * Create the session without touching the database.
     */
    Session::start();

    Session::put(
        'auth.user_id',
        123
    );

    $csrfTokenBeforeLogout = Csrf::token();

    check(
        Session::has('auth.user_id'),
        'Authenticated user session exists before logout.'
    );

    check(
        $csrfTokenBeforeLogout !== '',
        'CSRF token exists before logout.'
    );

    /*
     * AuthService::logout() does not use either dependency.
     *
     * Create a UserRepository instance without running its
     * constructor so the test does not require database configuration.
     */
    $repositoryReflection = new ReflectionClass(
        UserRepository::class
    );

    /** @var UserRepository $userRepository */
    $userRepository = $repositoryReflection
        ->newInstanceWithoutConstructor();

    $authService = new AuthService(
        $userRepository,
        new PasswordHasher()
    );

    $authService->logout();

    check(
        !Session::isStarted(),
        'Session is no longer active after logout.'
    );

    check(
        session_status() === PHP_SESSION_NONE,
        'PHP session has been destroyed after logout.'
    );

    /*
     * Starting a new session after logout must not restore
     * the authenticated session or the previous CSRF token.
     */
    Session::start();

    check(
        !Session::has('auth.user_id'),
        'Authenticated user ID is not restored after logout.'
    );

    $csrfTokenAfterLogout = Csrf::token();

    check(
        $csrfTokenAfterLogout !== $csrfTokenBeforeLogout,
        'New session receives a different CSRF token after logout.'
    );

    check(
        Csrf::validate($csrfTokenAfterLogout),
        'New CSRF token is valid in the new session.'
    );

    check(
        !Csrf::validate($csrfTokenBeforeLogout),
        'Previous CSRF token is invalid after logout.'
    );

    Session::destroy();

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.15 Logout tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::destroy();
    }

    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}