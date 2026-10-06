<?php

declare(strict_types=1);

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
    Session::start();

    Session::clear();

    /*
     * The unauthenticated lookup must not require a database.
     * getAuthenticatedUser() returns null before accessing the repository
     * when no authenticated user ID exists in the session.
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

    $user = $authService->getAuthenticatedUser();

    check(
        $user === null,
        'Unauthenticated session returns no user.'
    );

    check(
        !$authService->isAuthenticated(),
        'Unauthenticated session is reported as unauthenticated.'
    );

    Session::destroy();

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.16 /api/auth/me tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}