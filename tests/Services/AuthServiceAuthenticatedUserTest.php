<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Application;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;

$app = Application::getInstance();
$app->boot();

$userRepository = new UserRepository();
$passwordHasher = new PasswordHasher();

$authService = new AuthService(
    $userRepository,
    $passwordHasher
);

$results = [];

function check(bool $condition, string $message): void
{
    global $results;

    if (!$condition) {
        echo "FAIL: {$message}" . PHP_EOL;

        Session::destroy();

        exit(1);
    }

    $results[] = $message;
}

/*
 * Ensure the test starts from an unauthenticated state.
 */
Session::destroy();

/*
 * 1. No authentication identity.
 */
check(
    $authService->getAuthenticatedUser() === null,
    'Returns null when no user is authenticated.'
);

check(
    !$authService->isAuthenticated(),
    'Reports unauthenticated when no user ID exists.'
);

/*
 * 2. Use an existing user from the database.
 *
 * This assumes the seeded database contains user ID 1.
 */
$user = $userRepository->findById(1);

check(
    $user !== null,
    'Test user ID 1 exists.'
);

/*
 * 3. Store only the user ID in the session.
 */
Session::put(
    'auth.user_id',
    $user->getId()
);

check(
    $authService->isAuthenticated(),
    'Reports authenticated when auth.user_id exists.'
);

/*
 * 4. Resolve the authenticated user.
 */
$authenticatedUser = $authService->getAuthenticatedUser();

check(
    $authenticatedUser !== null,
    'Returns the authenticated User.'
);

check(
    $authenticatedUser->getId() === $user->getId(),
    'Retrieved user ID matches the session user ID.'
);

check(
    $authenticatedUser->getEmail() === $user->getEmail(),
    'Retrieved user email matches the database user.'
);

/*
 * 5. Invalid session value.
 */
Session::put(
    'auth.user_id',
    'invalid-user-id'
);

check(
    $authService->getAuthenticatedUser() === null,
    'Returns null for an invalid session user ID.'
);

check(
    !Session::has('auth.user_id'),
    'Removes invalid session authentication state.'
);

/*
 * 6. Nonexistent user.
 */
Session::put(
    'auth.user_id',
    PHP_INT_MAX
);

check(
    $authService->getAuthenticatedUser() === null,
    'Returns null for a nonexistent user.'
);

check(
    !Session::has('auth.user_id'),
    'Removes stale authentication state.'
);

/*
 * Cleanup.
 */
Session::destroy();

foreach ($results as $message) {
    echo "PASS: {$message}" . PHP_EOL;
}

echo PHP_EOL;
echo "All Phase 6.9 authenticated-user tests passed." . PHP_EOL;