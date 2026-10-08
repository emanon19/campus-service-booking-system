<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\LocationController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

require_once dirname(__DIR__) . '/bootstrap.php';

function createWithoutConstructor(
    string $className
): object {
    $reflection = new ReflectionClass($className);

    return $reflection->newInstanceWithoutConstructor();
}

function assertApiRouteTest(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }
}

$router = new Router();

/** @var AuthController $authController */
$authController = createWithoutConstructor(
    AuthController::class
);

/** @var ResourceTypeController $resourceTypeController */
$resourceTypeController = createWithoutConstructor(
    ResourceTypeController::class
);

/** @var LocationController $locationController */
$locationController = createWithoutConstructor(
    LocationController::class
);

/** @var ResourceController $resourceController */
$resourceController = createWithoutConstructor(
    ResourceController::class
);

/** @var AuthService $authService */
$authService = createWithoutConstructor(
    AuthService::class
);

$authMiddleware = new AuthMiddleware(
    $authService
);

$csrfMiddleware = new CsrfMiddleware();

$registerApiRoutes = require dirname(__DIR__, 2)
    . '/routes/api.php';

$registerApiRoutes(
    $router,
    $authController,
    $resourceTypeController,
    $locationController,
    $resourceController,
    $authMiddleware,
    $csrfMiddleware
);

$request = new Request(
    [],
    [],
    [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/auth/login',
    ],
    []
);

$response = $router->dispatch($request);

assertApiRouteTest(
    $response instanceof Response,
    'API login route returns a Response when CSRF validation fails.'
);

assertApiRouteTest(
    $response->statusCode() === 400,
    'API login route returns HTTP 400 for an invalid CSRF token.'
);

$content = $response->content();

assertApiRouteTest(
    is_string($content),
    'CSRF error response contains JSON content.'
);

$payload = json_decode(
    $content,
    true
);

assertApiRouteTest(
    is_array($payload),
    'CSRF error response contains a valid JSON payload.'
);

assertApiRouteTest(
    ($payload['error']['code'] ?? null) === 'CSRF_TOKEN_INVALID',
    'API login route returns the CSRF_TOKEN_INVALID error code.'
);

echo "PASS: API route registration attaches and executes CSRF middleware at runtime." . PHP_EOL;