<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$routeFile = $root . '/routes/api.php';

if (!is_file($routeFile)) {
    fwrite(STDERR, "FAIL: routes/api.php was not found.\n");
    exit(1);
}

$source = file_get_contents($routeFile);

if ($source === false) {
    fwrite(STDERR, "FAIL: Could not read routes/api.php.\n");
    exit(1);
}

$failures = 0;

/**
 * Assert an API route security contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertApiRouteContract(
    string $name,
    bool $condition
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";

        return;
    }

    $failures++;
    fwrite(STDERR, "FAIL: {$name}\n");
}


/**
 * Extract registered controller routes and their middleware.
 *
 * @param string $source Route registration source.
 * @return array<int, array{
 *     method: string,
 *     path: string,
 *     controller: string,
 *     action: string,
 *     middleware: string
 * }>
 */
function extractApiRoutes(string $source): array
{
    $pattern = '~\$router->(get|post|put|patch|delete)\(\s*'
        . '\'([^\']+)\'\s*,\s*'
        . '\[\s*\$(\w+)\s*,\s*\'(\w+)\'\s*\]\s*,\s*'
        . '(\[[\s\S]*?\])\s*\);~i';

    preg_match_all(
        $pattern,
        $source,
        $matches,
        PREG_SET_ORDER
    );

    $routes = [];

    foreach ($matches as $match) {
        $variable = $match[3];

        $controller = match ($variable) {
            'userController' => 'UserController',
            'roleController' => 'RoleController',
            'authController' => 'AuthController',
            'resourceTypeController' => 'ResourceTypeController',
            'locationController' => 'LocationController',
            'resourceController' => 'ResourceController',
            'timeSlotController' => 'TimeSlotController',
            'policyController' => 'PolicyController',
            'availabilityController' => 'AvailabilityController',
            'bookingController' => 'BookingController',
            'bookingApprovalController' => 'BookingApprovalController',
            'notificationController' => 'NotificationController',
            'auditLogController' => 'AuditLogController',
            'dashboardController' => 'DashboardController',
            default => $variable,
        };

        $routes[] = [
            'method' => strtoupper($match[1]),
            'path' => $match[2],
            'controller' => $controller,
            'action' => $match[4],
            'middleware' => $match[5],
        ];
    }

    return $routes;
}

$routes = extractApiRoutes($source);

/**
 * Find a route by HTTP method and path.
 *
 * @param array<int, array{
 *     method: string,
 *     path: string,
 *     controller: string,
 *     action: string,
 *     middleware: string
 * }> $routes Registered routes.
 * @param string $method HTTP method.
 * @param string $path Route path.
 * @return array{
 *     method: string,
 *     path: string,
 *     controller: string,
 *     action: string,
 *     middleware: string
 * }|null
 */
function findApiRoute(
    array $routes,
    string $method,
    string $path
): ?array {
    foreach ($routes as $route) {
        if (
            $route['method'] === strtoupper($method)
            && $route['path'] === $path
        ) {
            return $route;
        }
    }

    return null;
}

/**
 * Assert a route exists and uses required middleware.
 *
 * @param array<int, array{
 *     method: string,
 *     path: string,
 *     controller: string,
 *     action: string,
 *     middleware: string
 * }> $routes Registered routes.
 * @param string $method HTTP method.
 * @param string $path Route path.
 * @param string $controller Expected controller.
 * @param string $action Expected action.
 * @param bool $requiresCsrf Whether CSRF middleware is required.
 */
function assertProtectedApiRoute(
    array $routes,
    string $method,
    string $path,
    string $controller,
    string $action,
    bool $requiresCsrf
): void {
    $route = findApiRoute($routes, $method, $path);
    $exists = $route !== null;

    assertApiRouteContract(
        "{$method} {$path} is registered",
        $exists
    );

    if ($route === null) {
        return;
    }

    assertApiRouteContract(
        "{$method} {$path} maps to {$controller}::{$action}",
        $route['controller'] === $controller
        && $route['action'] === $action
    );

    assertApiRouteContract(
        "{$method} {$path} requires authentication",
        str_contains($route['middleware'], '$authMiddleware')
    );

    if ($requiresCsrf) {
        assertApiRouteContract(
            "{$method} {$path} requires CSRF protection",
            str_contains($route['middleware'], '$csrfMiddleware')
        );
    }
}

assertApiRouteContract(
    'Route registration includes UserController and RoleController',
    str_contains($source, 'UserController $userController')
    && str_contains($source, 'RoleController $roleController')
);

/* User endpoints. */
$userRoutes = [
    ['GET', '/api/users', 'index', false],
    ['POST', '/api/users', 'store', true],
    ['GET', '/api/users/{id}', 'show', false],
    ['PUT', '/api/users/{id}', 'update', true],
    ['PATCH', '/api/users/{id}', 'update', true],
    ['PATCH', '/api/users/{id}/activate', 'activate', true],
    ['PATCH', '/api/users/{id}/deactivate', 'deactivate', true],
];

foreach ($userRoutes as [$method, $path, $action, $csrf]) {
    assertProtectedApiRoute(
        $routes,
        $method,
        $path,
        'UserController',
        $action,
        $csrf
    );
}

/* Role endpoints. */
$roleRoutes = [
    ['GET', '/api/roles', 'index'],
    ['GET', '/api/roles/mine', 'mine'],
    ['GET', '/api/roles/{id}', 'show'],
];

foreach ($roleRoutes as [$method, $path, $action]) {
    assertProtectedApiRoute(
        $routes,
        $method,
        $path,
        'RoleController',
        $action,
        false
    );
}

/* Static role route must precede the dynamic ID route. */
$minePosition = strpos($source, "'/api/roles/mine'");
$idPosition = strpos($source, "'/api/roles/{id}'");

assertApiRouteContract(
    'Static /api/roles/mine route precedes /api/roles/{id}',
    $minePosition !== false
    && $idPosition !== false
    && $minePosition < $idPosition
);

/* Every registered state-changing controller route requires CSRF. */
foreach ($routes as $route) {
    if (!in_array($route['method'], ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        continue;
    }

    assertApiRouteContract(
        "{$route['method']} {$route['path']} includes CSRF middleware",
        str_contains($route['middleware'], '$csrfMiddleware')
    );
}

if ($failures > 0) {
    fwrite(STDERR, "\n{$failures} API route security check(s) failed.\n");
    exit(1);
}

echo "\nAll API route security checks passed.\n";