<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Controllers\AuthController;
use App\Core\Application;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;

use App\Validators\AuthValidator;

$app = Application::getInstance();
$app->boot();

$userRepository = new UserRepository();
$passwordHasher = new PasswordHasher();

$authService = new AuthService(
    $userRepository,
    $passwordHasher
);

$authValidator = new AuthValidator();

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
 * Ensure a clean authentication state.
 */
Session::destroy();

/*
 * Find a seeded user.
 */
$user = $userRepository->findById(1);

check(
    $user !== null,
    'Test user ID 1 exists.'
);

/*
 * Test /api/auth/me while unauthenticated.
 */
$request = new Request(
    query: [],
    body: [],
    server: [
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => '/api/auth/me',
        'SCRIPT_NAME' => '/index.php',
    ],
    files: []
);

$controller = new AuthController(
    $request,
    $authService,
    $authValidator
);

$response = $controller->me();

check(
    $response->statusCode() === 401,
    'me() returns HTTP 401 when unauthenticated.'
);

$payload = json_decode(
    (string) $response->content(),
    true,
    512,
    JSON_THROW_ON_ERROR
);

check(
    $payload['success'] === false,
    'me() returns success=false when unauthenticated.'
);

check(
    $payload['error']['code'] === 'AUTHENTICATION_REQUIRED',
    'me() returns AUTHENTICATION_REQUIRED error code.'
);

/*
 * Authenticate through the service so that the controller
 * can be tested without depending on the login credentials
 * of the seeded user.
 */
Session::put(
    'auth.user_id',
    $user->getId()
);

/*
 * Test /api/auth/me while authenticated.
 */
$authenticatedResponse = $controller->me();

check(
    $authenticatedResponse->statusCode() === 200,
    'me() returns HTTP 200 when authenticated.'
);

$authenticatedPayload = json_decode(
    (string) $authenticatedResponse->content(),
    true,
    512,
    JSON_THROW_ON_ERROR
);

check(
    $authenticatedPayload['success'] === true,
    'me() returns success=true when authenticated.'
);

check(
    $authenticatedPayload['data']['user']['id'] === $user->getId(),
    'me() returns the authenticated user ID.'
);

check(
    $authenticatedPayload['data']['user']['email'] === $user->getEmail(),
    'me() returns the authenticated user email.'
);

check(
    $authenticatedPayload['data']['user']['name'] === $user->getFullName(),
    'me() returns the authenticated user name.'
);

check(
    $authenticatedPayload['data']['user']['status'] === 'active'
        || $authenticatedPayload['data']['user']['status'] === 'inactive',
    'me() returns a valid user status.'
);

check(
    !array_key_exists(
        'password_hash',
        $authenticatedPayload['data']['user']
    ),
    'me() does not expose the password hash.'
);

/*
 * Test logout.
 */
$logoutRequest = new Request(
    query: [],
    body: [],
    server: [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/auth/logout',
        'SCRIPT_NAME' => '/index.php',
    ],
    files: []
);

$logoutController = new AuthController(
    $logoutRequest,
    $authService,
    $authValidator
);

$logoutResponse = $logoutController->logout();

check(
    $logoutResponse->statusCode() === 200,
    'logout() returns HTTP 200.'
);

check(
    !Session::isStarted(),
    'logout() destroys the session.'
);

$logoutPayload = json_decode(
    (string) $logoutResponse->content(),
    true,
    512,
    JSON_THROW_ON_ERROR
);

check(
    $logoutPayload['success'] === true,
    'logout() returns success=true.'
);

/*
 * Cleanup.
 */
Session::destroy();

foreach ($results as $message) {
    echo "PASS: {$message}" . PHP_EOL;
}

echo PHP_EOL;
echo "All Phase 6.10 AuthController tests passed." . PHP_EOL;