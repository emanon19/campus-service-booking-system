<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$files = [
    'navbar' => $root . '/resources/views/components/navbar.php',
    'layout' => $root . '/resources/views/layouts/app.php',
    'page' => $root . '/resources/views/notifications/index.php',
    'javascript' => $root . '/public/assets/js/pages/notifications/notifications.js',
    'styles' => $root . '/public/assets/css/notifications.css',
    'routes' => $root . '/routes/web.php',
    'controller' => $root . '/app/Controllers/ViewController.php',
];

$failures = 0;

/**
 * Assert a notification UI contract.
 *
 * @param string $description Test description.
 * @param bool $condition Assertion result.
 */
function assertNotificationUi(
    string $description,
    bool $condition
): void {
    global $failures;

    echo ($condition ? 'PASS: ' : 'FAIL: ') . $description . PHP_EOL;

    if (!$condition) {
        $failures++;
    }
}

foreach ($files as $name => $path) {
    assertNotificationUi(
        ucfirst($name) . ' file exists.',
        is_file($path)
    );
}

foreach ($files as $path) {
    if (!is_file($path)) {
        echo "\nNotification UI contract tests failed: {$failures}\n";
        exit(1);
    }
}

$navbar = (string) file_get_contents($files['navbar']);
$layout = (string) file_get_contents($files['layout']);
$page = (string) file_get_contents($files['page']);
$javascript = (string) file_get_contents($files['javascript']);
$routes = (string) file_get_contents($files['routes']);
$controller = (string) file_get_contents($files['controller']);

assertNotificationUi(
    'Navbar contains a notification dropdown.',
    str_contains($navbar, 'notificationDropdownToggle')
);

assertNotificationUi(
    'Navbar contains an unread badge.',
    str_contains($navbar, 'notificationUnreadBadge')
);

assertNotificationUi(
    'Navbar dropdown is restricted to authenticated sessions.',
    str_contains($navbar, '$isAuthenticated')
);

assertNotificationUi(
    'Layout loads notification styles.',
    str_contains($layout, 'assets/css/notifications.css')
);

assertNotificationUi(
    'Layout loads notification JavaScript.',
    str_contains($layout, 'assets/js/pages/notifications/notifications.js')
);

assertNotificationUi(
    'Notification page includes list, refresh, and pagination controls.',
    str_contains($page, 'data-notifications-list')
    && str_contains($page, 'data-notifications-refresh')
    && str_contains($page, 'data-notifications-next')
);

assertNotificationUi(
    'JavaScript calls the notification API endpoints.',
    str_contains($javascript, '/api/notifications/unread-count')
    && str_contains($javascript, '/api/notifications/read-all')
    && str_contains($javascript, '/read')
);

assertNotificationUi(
    'Mutating notification requests include the CSRF header when a token exists.',
    str_contains($javascript, "headers.set('X-CSRF-Token', token)")
);

assertNotificationUi(
    'Notification page route requires authentication middleware.',
    (bool) preg_match(
        '~\'/notifications\'[\s\S]{0,200}\[\$authMiddleware\]~',
        $routes
    )
);

assertNotificationUi(
    'View controller provides the notification page action.',
    (bool) preg_match(
        '~function\s+notifications\s*\(\s*Request\s+\$request\s*\)~',
        $controller
    )
);

echo PHP_EOL;

if ($failures > 0) {
    echo "Notification UI contract tests failed: {$failures}\n";
    exit(1);
}

echo "All notification UI contract tests passed.\n";