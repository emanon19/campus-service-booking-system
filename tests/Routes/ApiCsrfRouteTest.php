<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\AvailabilityController;
use App\Controllers\BookingApprovalController;
use App\Controllers\BookingController;
use App\Controllers\DashboardController;
use App\Controllers\LocationController;
use App\Controllers\NotificationController;
use App\Controllers\PolicyController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Controllers\TimeSlotController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

require_once dirname(__DIR__) . '/bootstrap.php';

/**
 * Create an instance without invoking its constructor.
 *
 * @param class-string $className Class to instantiate.
 * @return object Uninitialized instance for route-registration testing.
 */
function createRouteTestController(string $className): object
{
    return (new ReflectionClass($className))
        ->newInstanceWithoutConstructor();
}

/**
 * Assert a route-registration test condition.
 *
 * @param bool $condition Condition to verify.
 * @param string $message Failure message.
 */
function assertApiRouteTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

$router = new Router();

/** @var AuthService $authService */
$authService = createRouteTestController(AuthService::class);

$authMiddleware = new AuthMiddleware($authService);
$csrfMiddleware = new CsrfMiddleware();

$registerApiRoutes = require dirname(__DIR__, 2) . '/routes/api.php';

$registerApiRoutes(
    $router,
    createRouteTestController(AuthController::class),
    createRouteTestController(ResourceTypeController::class),
    createRouteTestController(LocationController::class),
    createRouteTestController(ResourceController::class),
    createRouteTestController(TimeSlotController::class),
    createRouteTestController(PolicyController::class),
    createRouteTestController(AvailabilityController::class),
    createRouteTestController(BookingController::class),
    createRouteTestController(BookingApprovalController::class),
    createRouteTestController(NotificationController::class),
    createRouteTestController(AuditLogController::class),
    createRouteTestController(DashboardController::class),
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
    'The login route returns a Response when CSRF validation fails.'
);

assertApiRouteTest(
    $response->statusCode() === 400,
    'The login route returns HTTP 400 for an invalid CSRF token.'
);

$content = $response->content();

assertApiRouteTest(
    is_string($content),
    'The CSRF error response contains JSON content.'
);

$payload = json_decode($content, true);

assertApiRouteTest(
    is_array($payload),
    'The CSRF error response contains valid JSON.'
);

assertApiRouteTest(
    ($payload['success'] ?? null) === false,
    'The CSRF error response sets success to false.'
);

assertApiRouteTest(
    ($payload['error']['code'] ?? null) === 'CSRF_TOKEN_INVALID',
    'The CSRF error response uses CSRF_TOKEN_INVALID.'
);

assertApiRouteTest(
    isset($payload['error']['message'])
        && is_string($payload['error']['message']),
    'The CSRF error response includes a human-readable message.'
);

assertApiRouteTest(
    isset($payload['error']['details'])
        && is_array($payload['error']['details']),
    'The CSRF error response includes an error details object.'
);

echo "PASS: API route registration and CSRF error response contract verified.\n";