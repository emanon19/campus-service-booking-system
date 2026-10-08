<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function check(bool $condition, string $message): void
{
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

final class InMemoryUserRepository extends UserRepository
{
    /**
     * @param User[] $users Users available to the test repository.
     */
    public function __construct(
        private array $users
    ) {
    }

    /**
     * Find a user by email without accessing the database.
     *
     * @param string $email User email address.
     * @return User|null Matching user or null.
     */
    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->getEmail() === $email) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Find a user by ID without accessing the database.
     *
     * @param int $id User ID.
     * @return User|null Matching user or null.
     */
    public function findById(int $id): ?User
    {
        foreach ($this->users as $user) {
            if ($user->getId() === $id) {
                return $user;
            }
        }

        return null;
    }
}

function createUser(
    PasswordHasher $hasher,
    int $id,
    string $email,
    bool $isActive = true
): User {
    return new User(
        id: $id,
        username: 'testuser' . $id,
        email: $email,
        passwordHash: $hasher->hash(
            'CorrectPassword123!'
        ),
        fullName: 'Test User ' . $id,
        phone: null,
        isActive: $isActive,
        createdAt: '2026-01-01 00:00:00+00',
        updatedAt: '2026-01-01 00:00:00+00'
    );
}

try {
    $_ENV['SESSION_NAME'] =
        'campus_booking_auth_service_test';

    $_ENV['SESSION_LIFETIME'] = '120';

    $_ENV['SESSION_SECURE'] = '0';

    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::destroy();
    }

    $hasher = new PasswordHasher();

    $activeUser = createUser(
        $hasher,
        101,
        'active@example.com'
    );

    $inactiveUser = createUser(
        $hasher,
        102,
        'inactive@example.com',
        false
    );

    $repository = new InMemoryUserRepository([
        $activeUser,
        $inactiveUser,
    ]);

    $authService = new AuthService(
        $repository,
        $hasher
    );

    /*
     * Successful authentication.
     */
    Session::start();

    $initialSessionId = Session::id();

    $initialCsrfToken = Csrf::token();

    $authenticatedUser = $authService->authenticate(
        'active@example.com',
        'CorrectPassword123!'
    );

    $authenticatedSessionId = Session::id();

    $authenticatedCsrfToken = Csrf::token();

    check(
        $authenticatedUser->getId() === 101,
        'Valid credentials return the authenticated user.'
    );

    check(
        $authService->isAuthenticated(),
        'Successful authentication creates an authenticated session.'
    );

    check(
        Session::get('auth.user_id') === 101,
        'Authenticated user ID is stored in the expected session key.'
    );

    check(
        $authService->getAuthenticatedUser()?->getId() === 101,
        'Authenticated user can be retrieved from the session.'
    );

    check(
        $authenticatedSessionId !== $initialSessionId,
        'Successful authentication regenerates the session ID.'
    );

    check(
        $authenticatedCsrfToken !== $initialCsrfToken,
        'Successful authentication regenerates the CSRF token.'
    );

    check(
        Csrf::validate($authenticatedCsrfToken),
        'Regenerated CSRF token is valid after authentication.'
    );

    check(
        !Csrf::validate($initialCsrfToken),
        'Previous CSRF token is invalid after authentication.'
    );

    /*
     * Invalid password.
     */
    try {
        $authService->authenticate(
            'active@example.com',
            'WrongPassword123!'
        );

        throw new RuntimeException(
            'FAIL: Invalid password should throw AuthenticationException.'
        );
    } catch (AuthenticationException $exception) {
        check(
            $exception->errorCode() === 'INVALID_CREDENTIALS',
            'Invalid password returns INVALID_CREDENTIALS.'
        );

        check(
            $exception->statusCode() === 401,
            'Invalid password returns HTTP 401.'
        );

        check(
            $exception->getMessage() === 'Invalid email or password.',
            'Invalid password uses the generic authentication message.'
        );
    }

    /*
     * Unknown email.
     */
    Session::destroy();

    try {
        $authService->authenticate(
            'unknown@example.com',
            'CorrectPassword123!'
        );

        throw new RuntimeException(
            'FAIL: Unknown email should throw AuthenticationException.'
        );
    } catch (AuthenticationException $exception) {
        check(
            $exception->errorCode() === 'INVALID_CREDENTIALS',
            'Unknown email returns INVALID_CREDENTIALS.'
        );

        check(
            $exception->statusCode() === 401,
            'Unknown email returns HTTP 401.'
        );

        check(
            $exception->getMessage() === 'Invalid email or password.',
            'Unknown email uses the same generic authentication message.'
        );
    }

    /*
     * Inactive account.
     */
    try {
        $authService->authenticate(
            'inactive@example.com',
            'CorrectPassword123!'
        );

        throw new RuntimeException(
            'FAIL: Inactive account should throw AuthenticationException.'
        );
    } catch (AuthenticationException $exception) {
        check(
            $exception->errorCode() === 'ACCOUNT_INACTIVE',
            'Inactive account returns ACCOUNT_INACTIVE.'
        );

        check(
            $exception->statusCode() === 401,
            'Inactive account returns HTTP 401.'
        );

        check(
            $exception->getMessage() === 'Authentication failed.',
            'Inactive account uses the authentication failure message.'
        );
    }

    /*
     * Invalid session value.
     */
    Session::start();

    Session::put(
        'auth.user_id',
        'not-a-user-id'
    );

    check(
        !$authService->isAuthenticated(),
        'Invalid session user ID is not considered authenticated.'
    );

    check(
        $authService->getAuthenticatedUser() === null,
        'Invalid session user ID cannot resolve an authenticated user.'
    );

    check(
        !Session::has('auth.user_id'),
        'Invalid session user ID is removed from the session.'
    );

    /*
     * Missing session user.
     */
    Session::put(
        'auth.user_id',
        999999
    );

    check(
        $authService->getAuthenticatedUser() === null,
        'Non-existent session user is rejected.'
    );

    check(
        !Session::has('auth.user_id'),
        'Non-existent session user ID is removed from the session.'
    );

    /*
     * Logout.
     */
    Session::put(
        'auth.user_id',
        101
    );

    check(
        $authService->isAuthenticated(),
        'Authenticated session exists before logout.'
    );

    $authService->logout();

    check(
        !Session::isStarted(),
        'Logout destroys the PHP session.'
    );

    check(
        session_status() === PHP_SESSION_NONE,
        'Logout leaves PHP session status inactive.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All AuthService tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        Session::destroy();
    }

    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}