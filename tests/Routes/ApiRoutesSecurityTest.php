<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$routeFile = $projectRoot . '/routes/api.php';

if (!is_file($routeFile)) {
    throw new RuntimeException(
        'API route file was not found: ' . $routeFile
    );
}

$source = file_get_contents($routeFile);

if ($source === false) {
    throw new RuntimeException('Unable to read routes/api.php.');
}

/**
 * Assert an API route security contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract passed.
 */
function assertApiRouteContract(string $name, bool $condition): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $name);
    }

    echo 'PASS: ' . $name . PHP_EOL;
}

/**
 * Extract registered routes and their middleware expressions.
 *
 * @param string $source API route source code.
 * @return array<string, array{method: string, path: string, middleware: string}>
 */
function extractApiRoutes(string $source): array
{
    $pattern = '/\$router->(get|post|put|patch|delete)\s*\(\s*'
        . '\'([^\']+)\'\s*,\s*'
        . '\[[^\]]+\]\s*,\s*'
        . '\[([^\]]*)\]\s*\);/s';

    preg_match_all(
        $pattern,
        $source,
        $matches,
        PREG_SET_ORDER
    );

    $routes = [];

    foreach ($matches as $match) {
        $key = strtoupper($match[1]) . ' ' . $match[2];

        $routes[$key] = [
            'method' => strtoupper($match[1]),
            'path' => $match[2],
            'middleware' => $match[3],
        ];
    }

    return $routes;
}

/**
 * Find a registered route.
 *
 * @param array<string, array{method: string, path: string, middleware: string}> $routes Registered routes.
 * @param string $method HTTP method.
 * @param string $path Route path.
 * @return array{method: string, path: string, middleware: string}|null
 */
function findApiRoute(
    array $routes,
    string $method,
    string $path
): ?array {
    return $routes[strtoupper($method) . ' ' . $path] ?? null;
}

/**
 * Assert a route has a specific middleware expression.
 *
 * @param array<string, array{method: string, path: string, middleware: string}> $routes Registered routes.
 * @param string $method HTTP method.
 * @param string $path Route path.
 * @param string $middleware Required middleware expression.
 */
function assertRouteHasMiddleware(
    array $routes,
    string $method,
    string $path,
    string $middleware
): void {
    $route = findApiRoute($routes, $method, $path);

    assertApiRouteContract(
        strtoupper($method) . ' ' . $path . ' requires ' . $middleware,
        $route !== null
            && str_contains($route['middleware'], $middleware)
    );
}

/**
 * Assert a route does not have a middleware expression.
 *
 * @param array<string, array{method: string, path: string, middleware: string}> $routes Registered routes.
 * @param string $method HTTP method.
 * @param string $path Route path.
 * @param string $middleware Forbidden middleware expression.
 */
function assertRouteLacksMiddleware(
    array $routes,
    string $method,
    string $path,
    string $middleware
): void {
    $route = findApiRoute($routes, $method, $path);

    assertApiRouteContract(
        strtoupper($method) . ' ' . $path . ' excludes ' . $middleware,
        $route !== null
            && !str_contains($route['middleware'], $middleware)
    );
}

$routes = extractApiRoutes($source);

assertApiRouteContract(
    'API routes are registered',
    $routes !== []
);

assertApiRouteContract(
    'RoleMiddleware is imported',
    str_contains($source, 'use App\\Middleware\\RoleMiddleware;')
);

assertApiRouteContract(
    'PermissionMiddleware is imported',
    str_contains($source, 'use App\\Middleware\\PermissionMiddleware;')
);

assertApiRouteContract(
    'AuthorizationService is injected into the route registrar',
    str_contains($source, 'AuthorizationService $authorizationService')
);

assertApiRouteContract(
    'Admin role middleware is configured',
    preg_match(
        '/new\s+RoleMiddleware\s*\(\s*\$authorizationService\s*,\s*\[\'admin\'\]\s*\)/',
        $source
    ) === 1
);

/*
|--------------------------------------------------------------------------
| Authentication and CSRF
|--------------------------------------------------------------------------
*/

foreach ($routes as $route) {
    $key = $route['method'] . ' ' . $route['path'];
    $middleware = $route['middleware'];

    if ($key === 'POST /api/auth/login') {
        assertApiRouteContract(
            $key . ' uses CSRF middleware',
            str_contains($middleware, '$csrfMiddleware')
        );

        assertApiRouteContract(
            $key . ' does not require prior authentication',
            !str_contains($middleware, '$authMiddleware')
        );

        continue;
    }

    assertApiRouteContract(
        $key . ' requires authentication',
        str_contains($middleware, '$authMiddleware')
    );

    if (in_array($route['method'], ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        assertApiRouteContract(
            $key . ' requires CSRF protection',
            str_contains($middleware, '$csrfMiddleware')
        );
    }
}

/*
|--------------------------------------------------------------------------
| Admin-only routes
|--------------------------------------------------------------------------
*/

$adminOnlyRoutes = [
    ['POST', '/api/users'],
    ['PATCH', '/api/users/{id}/activate'],
    ['PATCH', '/api/users/{id}/deactivate'],
    ['GET', '/api/roles'],
    ['GET', '/api/roles/{id}'],
    ['POST', '/api/resource-types'],
    ['PUT', '/api/resource-types/{id}'],
    ['PATCH', '/api/resource-types/{id}/activate'],
    ['PATCH', '/api/resource-types/{id}/deactivate'],
    ['POST', '/api/locations'],
    ['PUT', '/api/locations/{id}'],
    ['PATCH', '/api/locations/{id}/activate'],
    ['PATCH', '/api/locations/{id}/deactivate'],
    ['POST', '/api/time-slots'],
    ['PUT', '/api/time-slots/{id}'],
    ['DELETE', '/api/time-slots/{id}'],
    ['PATCH', '/api/time-slots/{id}/activate'],
    ['PATCH', '/api/time-slots/{id}/deactivate'],
    ['GET', '/api/policies'],
    ['GET', '/api/policies/key/{key}'],
    ['GET', '/api/policies/{id}'],
    ['POST', '/api/policies'],
    ['PUT', '/api/policies/{id}'],
    ['DELETE', '/api/policies/{id}'],
    ['PATCH', '/api/policies/{id}/activate'],
    ['PATCH', '/api/policies/{id}/deactivate'],
    ['GET', '/api/admin/audit-logs'],
];

foreach ($adminOnlyRoutes as [$method, $path]) {
    assertRouteHasMiddleware(
        $routes,
        $method,
        $path,
        '$adminRoleMiddleware'
    );
}

/*
|--------------------------------------------------------------------------
| Permission-protected routes
|--------------------------------------------------------------------------
*/

$permissionRoutes = [
    ['GET', '/api/users', 'users.view'],
    ['GET', '/api/users/{id}', 'users.view'],
    ['POST', '/api/users', 'users.create'],
    ['PUT', '/api/users/{id}', 'users.update'],
    ['PATCH', '/api/users/{id}', 'users.update'],
    ['PATCH', '/api/users/{id}/activate', 'users.update'],
    ['PATCH', '/api/users/{id}/deactivate', 'users.update'],

    ['GET', '/api/roles', 'roles.view'],
    ['GET', '/api/roles/{id}', 'roles.view'],

    ['GET', '/api/resource-types', 'resource_types.view'],
    ['GET', '/api/resource-types/{id}', 'resource_types.view'],
    ['POST', '/api/resource-types', 'resource_types.create'],
    ['PUT', '/api/resource-types/{id}', 'resource_types.update'],
    ['PATCH', '/api/resource-types/{id}/activate', 'resource_types.update'],
    ['PATCH', '/api/resource-types/{id}/deactivate', 'resource_types.update'],

    ['GET', '/api/locations', 'locations.view'],
    ['GET', '/api/locations/{id}', 'locations.view'],
    ['POST', '/api/locations', 'locations.create'],
    ['PUT', '/api/locations/{id}', 'locations.update'],
    ['PATCH', '/api/locations/{id}/activate', 'locations.update'],
    ['PATCH', '/api/locations/{id}/deactivate', 'locations.update'],

    ['GET', '/api/resources', 'resources.view'],
    ['GET', '/api/resources/{id}', 'resources.view'],
    ['POST', '/api/resources', 'resources.create'],
    ['PUT', '/api/resources/{id}', 'resources.update'],
    ['DELETE', '/api/resources/{id}', 'resources.delete'],
    ['PATCH', '/api/resources/{id}/activate', 'resources.update'],
    ['PATCH', '/api/resources/{id}/deactivate', 'resources.update'],

    ['GET', '/api/time-slots', 'time_slots.view'],
    ['GET', '/api/time-slots/{id}', 'time_slots.view'],
    ['POST', '/api/time-slots', 'time_slots.create'],
    ['PUT', '/api/time-slots/{id}', 'time_slots.update'],
    ['DELETE', '/api/time-slots/{id}', 'time_slots.delete'],
    ['PATCH', '/api/time-slots/{id}/activate', 'time_slots.update'],
    ['PATCH', '/api/time-slots/{id}/deactivate', 'time_slots.update'],

    ['GET', '/api/bookings', 'bookings.view'],
    ['GET', '/api/bookings/{id}', 'bookings.view'],
    ['POST', '/api/bookings', 'bookings.create'],
    ['PUT', '/api/bookings/{id}', 'bookings.update'],
    ['PATCH', '/api/bookings/{id}/cancel', 'bookings.cancel'],

    ['GET', '/api/approvals', 'approvals.view'],
    ['POST', '/api/approvals/{id}/approve', 'approvals.approve'],
    ['POST', '/api/approvals/{id}/reject', 'approvals.reject'],

    ['GET', '/api/policies', 'system_settings.view'],
    ['GET', '/api/policies/key/{key}', 'system_settings.view'],
    ['GET', '/api/policies/{id}', 'system_settings.view'],
    ['POST', '/api/policies', 'system_settings.update'],
    ['PUT', '/api/policies/{id}', 'system_settings.update'],
    ['DELETE', '/api/policies/{id}', 'system_settings.update'],
    ['PATCH', '/api/policies/{id}/activate', 'system_settings.update'],
    ['PATCH', '/api/policies/{id}/deactivate', 'system_settings.update'],

    ['GET', '/api/admin/audit-logs', 'audit_logs.view'],
    ['GET', '/api/reports', 'reports.view'],
    ['GET', '/api/reports/export/excel', 'reports.export'],
    ['GET', '/api/reports/export/pdf', 'reports.export'],
];

foreach ($permissionRoutes as [$method, $path, $permission]) {
    assertRouteHasMiddleware(
        $routes,
        $method,
        $path,
        "\$permission('$permission')"
    );
}

/*
|--------------------------------------------------------------------------
| Routes intentionally available to any authenticated user
|--------------------------------------------------------------------------
*/

assertRouteLacksMiddleware(
    $routes,
    'GET',
    '/api/roles/mine',
    '$adminRoleMiddleware'
);

assertRouteLacksMiddleware(
    $routes,
    'GET',
    '/api/bookings/mine',
    '$permission('
);

assertRouteLacksMiddleware(
    $routes,
    'GET',
    '/api/availability',
    '$permission('
);

assertRouteLacksMiddleware(
    $routes,
    'GET',
    '/api/dashboard',
    '$adminRoleMiddleware'
);

/*
|--------------------------------------------------------------------------
| Route ordering and registration contract
|--------------------------------------------------------------------------
*/

$minePosition = strpos($source, "'/api/roles/mine'");
$roleIdPosition = strpos($source, "'/api/roles/{id}'");

assertApiRouteContract(
    'Static roles/mine route is registered before roles/{id}',
    $minePosition !== false
        && $roleIdPosition !== false
        && $minePosition < $roleIdPosition
);

$bookingMinePosition = strpos($source, "'/api/bookings/mine'");
$bookingIdPosition = strpos($source, "'/api/bookings/{id}'");

assertApiRouteContract(
    'Static bookings/mine route is registered before bookings/{id}',
    $bookingMinePosition !== false
        && $bookingIdPosition !== false
        && $bookingMinePosition < $bookingIdPosition
);

echo 'All API route security tests passed.' . PHP_EOL;