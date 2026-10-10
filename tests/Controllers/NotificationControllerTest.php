<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$controllerPath = $root . '/app/Controllers/NotificationController.php';
$routesPath = $root . '/routes/api.php';
$indexPath = $root . '/public/index.php';

$failures = 0;

/**
 * Assert a notification API contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertNotificationApi(
    string $name,
    bool $condition
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";
        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}

/**
 * Check whether a route declaration contains the expected middleware.
 *
 * @param string $routes Route source code.
 * @param string $path API route path.
 * @param array<string> $middleware Required middleware variable names.
 * @return bool Whether the route contains all required middleware.
 */
function notificationRouteHasMiddleware(
    string $routes,
    string $path,
    array $middleware
): bool {
    $quotedPath = preg_quote($path, '~');

    $pattern = '~\$router->(?:get|post|put|patch|delete)\s*\(\s*'
        . "'" . $quotedPath . "'"
        . '\s*,[\s\S]*?'
        . '\);~';

    if (!preg_match($pattern, $routes, $matches)) {
        return false;
    }

    $routeDeclaration = $matches[0];

    foreach ($middleware as $middlewareName) {
        $middlewarePattern = '~\$' . preg_quote($middlewareName, '~') . '\b~';

        if (!preg_match($middlewarePattern, $routeDeclaration)) {
            return false;
        }
    }

    return true;
}

assertNotificationApi(
    'Notification controller exists.',
    is_file($controllerPath)
);

assertNotificationApi(
    'Notification routes exist.',
    is_file($routesPath)
);

assertNotificationApi(
    'Application entry point exists.',
    is_file($indexPath)
);

if (
    !is_file($controllerPath)
    || !is_file($routesPath)
    || !is_file($indexPath)
) {
    exit(1);
}

$controller = (string) file_get_contents($controllerPath);
$routes = (string) file_get_contents($routesPath);
$index = (string) file_get_contents($indexPath);

assertNotificationApi(
    'List endpoint invokes the list service action.',
    str_contains($controller, "'action' => 'list'")
);

assertNotificationApi(
    'Unread-count endpoint invokes the count_unread service action.',
    str_contains($controller, "'action' => 'count_unread'")
);

assertNotificationApi(
    'Mark-as-read endpoint invokes the mark_read service action.',
    str_contains($controller, "'action' => 'mark_read'")
);

assertNotificationApi(
    'Mark-all-as-read endpoint invokes the mark_all_read service action.',
    str_contains($controller, "'action' => 'mark_all_read'")
);

assertNotificationApi(
    'Recipient ID is resolved from server-side session data.',
    str_contains($controller, '$_SESSION')
    && str_contains($controller, 'authenticatedUserId')
);

assertNotificationApi(
    'Controller does not read recipient ID from GET or POST parameters.',
    !preg_match('~\$_GET\s*\[\s*[\'"]user_id[\'"]\s*\]~', $controller)
    && !preg_match('~\$_POST\s*\[\s*[\'"]user_id[\'"]\s*\]~', $controller)
);

assertNotificationApi(
    'List endpoint requires authentication middleware.',
    notificationRouteHasMiddleware(
        $routes,
        '/api/notifications',
        ['authMiddleware']
    )
);

assertNotificationApi(
    'Unread-count endpoint requires authentication middleware.',
    notificationRouteHasMiddleware(
        $routes,
        '/api/notifications/unread-count',
        ['authMiddleware']
    )
);

assertNotificationApi(
    'Mark-as-read endpoint requires authentication and CSRF middleware.',
    notificationRouteHasMiddleware(
        $routes,
        '/api/notifications/{id}/read',
        ['authMiddleware', 'csrfMiddleware']
    )
);

assertNotificationApi(
    'Mark-all-as-read endpoint requires authentication and CSRF middleware.',
    notificationRouteHasMiddleware(
        $routes,
        '/api/notifications/read-all',
        ['authMiddleware', 'csrfMiddleware']
    )
);

assertNotificationApi(
    'Notification controller is instantiated in the application.',
    str_contains($index, 'new NotificationController(')
);

assertNotificationApi(
    'Notification controller is passed to API route registration.',
    (bool) preg_match(
        '~\$registerApiRoutes\s*\([\s\S]*?\$notificationController\b~',
        $index
    )
);

echo "\n";

if ($failures > 0) {
    echo "Notification API contract tests failed: {$failures}\n";
    exit(1);
}

echo "All notification API contract tests passed.\n";
