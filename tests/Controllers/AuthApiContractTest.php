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
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

try {
    Session::destroy();

    $controller = new AuthController(
        new Request(
            query: [],
            body: [],
            server: [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/api/auth/me',
                'SCRIPT_NAME' => '/index.php',
            ],
            files: []
        ),
        $authService,
        $authValidator
    );

    $response = $controller->me();

    $payload = json_decode(
        (string) $response->content(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    check(
        $response->statusCode() === 401,
        'Unauthenticated /me returns HTTP 401.'
    );

    check(
        $payload['success'] === false,
        'Error response contains success=false.'
    );

    check(
        isset($payload['error']),
        'Error response contains error.'
    );

    check(
        $payload['error']['code'] === 'AUTHENTICATION_REQUIRED',
        'Error response contains the correct error code.'
    );

    check(
        $payload['error']['message'] === 'Authentication required.',
        'Error response contains the correct error message.'
    );

    check(
        array_key_exists('details', $payload['error']),
        'Error response contains details.'
    );

    $user = $userRepository->findById(1);

    check(
        $user !== null,
        'Test user ID 1 exists.'
    );

    Session::put(
        'auth.user_id',
        $user->getId()
    );

    $authenticatedResponse = $controller->me();

    $authenticatedPayload = json_decode(
        (string) $authenticatedResponse->content(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    check(
        $authenticatedResponse->statusCode() === 200,
        'Authenticated /me returns HTTP 200.'
    );

    check(
        $authenticatedPayload['success'] === true,
        'Success response contains success=true.'
    );

    check(
        isset($authenticatedPayload['data']),
        'Success response contains data.'
    );

    check(
        isset($authenticatedPayload['data']['user']),
        'Authenticated /me contains user data.'
    );

    check(
        !isset($authenticatedPayload['error']),
        'Success response does not contain error.'
    );

    check(
        $authenticatedPayload['data']['user']['id'] === $user->getId(),
        'Authenticated /me returns the correct user ID.'
    );

    Session::destroy();

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.12 authentication API contract tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    Session::destroy();

    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}