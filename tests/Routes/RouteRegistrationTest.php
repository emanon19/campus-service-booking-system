<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$projectRoot = dirname(__DIR__, 2);

$webRoutesPath = $projectRoot . '/routes/web.php';
$apiRoutesPath = $projectRoot . '/routes/api.php';
$frontControllerPath = $projectRoot . '/public/index.php';

if (!is_file($webRoutesPath)) {
    throw new RuntimeException(
        'FAIL: routes/web.php does not exist.'
    );
}

if (!is_file($apiRoutesPath)) {
    throw new RuntimeException(
        'FAIL: routes/api.php does not exist.'
    );
}

if (!is_file($frontControllerPath)) {
    throw new RuntimeException(
        'FAIL: public/index.php does not exist.'
    );
}

$webRoutes = file_get_contents($webRoutesPath);
$apiRoutes = file_get_contents($apiRoutesPath);
$frontController = file_get_contents($frontControllerPath);

if ($webRoutes === false) {
    throw new RuntimeException(
        'FAIL: Unable to read routes/web.php.'
    );
}

if ($apiRoutes === false) {
    throw new RuntimeException(
        'FAIL: Unable to read routes/api.php.'
    );
}

if ($frontController === false) {
    throw new RuntimeException(
        'FAIL: Unable to read public/index.php.'
    );
}

if (!str_contains($webRoutes, 'return static function')) {
    throw new RuntimeException(
        'FAIL: routes/web.php must return a route registrar.'
    );
}

if (!str_contains($apiRoutes, 'return static function')) {
    throw new RuntimeException(
        'FAIL: routes/api.php must return a route registrar.'
    );
}

$webRoutePatterns = [
    '/',
    '/login',
    '/health',
    '/resource-types',
    '/locations',
    '/resources',
    '/resources/create',
    '/resources/{id}',
];

foreach ($webRoutePatterns as $route) {
    if (!str_contains($webRoutes, "'{$route}'")) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Web route [%s] is not registered in routes/web.php.',
                $route
            )
        );
    }

    if (str_contains($frontController, "'{$route}'")) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Web route [%s] is still declared in public/index.php.',
                $route
            )
        );
    }
}

$apiRoutePatterns = [
    '/api/auth/login',
    '/api/auth/logout',
    '/api/auth/me',
    '/api/resource-types',
    '/api/resource-types/{id}',
    '/api/resource-types/{id}/activate',
    '/api/resource-types/{id}/deactivate',
    '/api/locations',
    '/api/locations/{id}',
    '/api/locations/{id}/activate',
    '/api/locations/{id}/deactivate',
    '/api/resources',
    '/api/resources/{id}',
    '/api/resources/{id}/activate',
    '/api/resources/{id}/deactivate',
];

foreach ($apiRoutePatterns as $route) {
    if (!str_contains($apiRoutes, "'{$route}'")) {
        throw new RuntimeException(
            sprintf(
                'FAIL: API route [%s] is not registered in routes/api.php.',
                $route
            )
        );
    }

    if (str_contains($frontController, "'{$route}'")) {
        throw new RuntimeException(
            sprintf(
                'FAIL: API route [%s] is still declared in public/index.php.',
                $route
            )
        );
    }
}

$webRegistrar = require $webRoutesPath;
$apiRegistrar = require $apiRoutesPath;

if (!is_callable($webRegistrar)) {
    throw new RuntimeException(
        'FAIL: routes/web.php must return a callable registrar.'
    );
}

if (!is_callable($apiRegistrar)) {
    throw new RuntimeException(
        'FAIL: routes/api.php must return a callable registrar.'
    );
}

$routePattern = '/\$router->(get|post|put|patch|delete)\(\s*[\'"]([^\'"]+)[\'"]/';

if (
    !preg_match_all(
        $routePattern,
        $webRoutes,
        $webMatches,
        PREG_SET_ORDER
    )
) {
    throw new RuntimeException(
        'FAIL: No web routes were found in routes/web.php.'
    );
}

if (
    !preg_match_all(
        $routePattern,
        $apiRoutes,
        $apiMatches,
        PREG_SET_ORDER
    )
) {
    throw new RuntimeException(
        'FAIL: No API routes were found in routes/api.php.'
    );
}

$webRegisteredRoutes = [];

foreach ($webMatches as $match) {
    $webRegisteredRoutes[] =
        strtoupper($match[1])
        . ' '
        . $match[2];
}

$apiRegisteredRoutes = [];

foreach ($apiMatches as $match) {
    $apiRegisteredRoutes[] =
        strtoupper($match[1])
        . ' '
        . $match[2];
}

if (
    count($webRegisteredRoutes)
    !== count(array_unique($webRegisteredRoutes))
) {
    throw new RuntimeException(
        'FAIL: Duplicate HTTP method + web route definitions detected.'
    );
}

if (
    count($apiRegisteredRoutes)
    !== count(array_unique($apiRegisteredRoutes))
) {
    throw new RuntimeException(
        'FAIL: Duplicate HTTP method + API route definitions detected.'
    );
}

if (
    preg_match(
        '/\$router->(?:get|post|put|patch|delete)\s*\(/',
        $frontController
    ) === 1
) {
    throw new RuntimeException(
        'FAIL: Route declarations must not exist in public/index.php.'
    );
}

if (
    !str_contains(
        $frontController,
        "\$registerWebRoutes = require dirname(__DIR__) . '/routes/web.php';"
    )
) {
    throw new RuntimeException(
        'FAIL: public/index.php does not load routes/web.php.'
    );
}

if (
    !str_contains(
        $frontController,
        "\$registerApiRoutes = require dirname(__DIR__) . '/routes/api.php';"
    )
) {
    throw new RuntimeException(
        'FAIL: public/index.php does not load routes/api.php.'
    );
}

$webMiddlewareRequirements = [
    '/login' => '[$csrfMiddleware]',
    '/resource-types' => '[$authMiddleware]',
    '/locations' => '[$authMiddleware]',
    '/resources' => '[$authMiddleware]',
    '/resources/create' => '[$authMiddleware]',
    '/resources/{id}' => '[$authMiddleware]',
];

foreach ($webMiddlewareRequirements as $route => $middleware) {
    $routePosition = strpos(
        $webRoutes,
        "'{$route}'"
    );

    if ($routePosition === false) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Web route [%s] is missing.',
                $route
            )
        );
    }

    $routeSection = substr(
        $webRoutes,
        $routePosition,
        500
    );

    if (!str_contains($routeSection, $middleware)) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Middleware for web route [%s] is missing.',
                $route
            )
        );
    }
}

$apiAuthenticationRoutes = [
    '/api/auth/logout',
    '/api/resource-types',
    '/api/resource-types/{id}',
    '/api/resource-types/{id}/activate',
    '/api/resource-types/{id}/deactivate',
    '/api/locations',
    '/api/locations/{id}',
    '/api/locations/{id}/activate',
    '/api/locations/{id}/deactivate',
    '/api/resources',
    '/api/resources/{id}',
    '/api/resources/{id}/activate',
    '/api/resources/{id}/deactivate',
];

foreach ($apiAuthenticationRoutes as $route) {
    $routePosition = strpos(
        $apiRoutes,
        "'{$route}'"
    );

    if ($routePosition === false) {
        throw new RuntimeException(
            sprintf(
                'FAIL: API route [%s] is missing.',
                $route
            )
        );
    }

    $routeSection = substr(
        $apiRoutes,
        $routePosition,
        500
    );

    if (!str_contains($routeSection, '$authMiddleware')) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Authentication middleware for API route [%s] is missing.',
                $route
            )
        );
    }
}

echo "PASS: Web and API route ownership, registration, middleware, and duplicate checks passed.\n";