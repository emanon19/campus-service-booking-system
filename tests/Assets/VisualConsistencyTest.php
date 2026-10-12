<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

function assertVisualConsistency(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }

    echo "PASS: {$message}" . PHP_EOL;
}

/**
 * @param string $path
 * @param string $description
 */
function readVisualFile(string $path, string $description): string
{
    assertVisualConsistency(is_file($path), "{$description} exists");
    $content = file_get_contents($path);
    assertVisualConsistency(is_string($content), "{$description} is readable");
    return $content;
}

$foundation = readVisualFile($projectRoot . '/public/assets/css/app.css', 'Application stylesheet');
$components = readVisualFile($projectRoot . '/public/assets/css/components.css', 'Shared component stylesheet');
$bookings = readVisualFile($projectRoot . '/public/assets/css/bookings.css', 'Booking stylesheet');
$locations = readVisualFile($projectRoot . '/public/assets/css/locations.css', 'Location stylesheet');
$notifications = readVisualFile($projectRoot . '/public/assets/css/notifications.css', 'Notification stylesheet');
$resourceTypes = readVisualFile($projectRoot . '/public/assets/css/resource-types.css', 'Resource type stylesheet');
$theme = readVisualFile($projectRoot . '/public/assets/css/theme.css', 'Theme stylesheet');
$adminLayout = readVisualFile($projectRoot . '/resources/views/layouts/admin.php', 'Administration layout');
$appLayout = readVisualFile($projectRoot . '/resources/views/layouts/app.php', 'Application layout');

foreach ([
    '--app-font-family', '--app-body-font-size', '--app-body-font-size-mobile', '--app-heading-line-height',
    '--app-page-bg', '--app-surface', '--app-text', '--app-text-muted', '--app-border', '--app-border-subtle',
    '--app-primary', '--app-primary-hover', '--app-success-text', '--app-success-bg', '--app-warning-text',
    '--app-warning-bg', '--app-danger-text', '--app-danger-bg', '--app-danger', '--app-focus-ring',
    '--app-danger-focus-ring', '--app-content-max-width', '--app-radius-sm', '--app-radius-md',
    '--app-radius-lg', '--app-radius-pill', '--app-shadow-sm', '--app-transition',
] as $token) {
    assertVisualConsistency(str_contains($foundation, $token . ':'), "Design token {$token} is defined");
}

foreach ([
    'components.css' => $components,
    'bookings.css' => $bookings,
    'locations.css' => $locations,
    'notifications.css' => $notifications,
    'resource-types.css' => $resourceTypes,
] as $filename => $stylesheet) {
    assertVisualConsistency(str_contains($stylesheet, 'var(--app-'), "{$filename} uses shared design tokens");
}

foreach ([
    'var(--app-warning-text)', 'var(--app-warning-bg)', 'var(--app-success-text)',
    'var(--app-success-bg)', 'var(--app-danger-text)', 'var(--app-danger-bg)', 'var(--app-radius-pill)',
] as $token) {
    assertVisualConsistency(str_contains($bookings, $token), "Booking status styles use {$token}");
}
foreach ([
    'var(--app-border-subtle)', 'var(--app-text-muted)', 'var(--app-notification-hover-bg)',
    'var(--app-notification-unread-bg)', 'var(--app-notification-unread-hover-bg)',
] as $token) {
    assertVisualConsistency(str_contains($notifications, $token), "Notification styles use {$token}");
}
assertVisualConsistency(str_contains($components, 'var(--app-danger-focus-ring)'), 'Invalid fields use shared danger focus ring');
assertVisualConsistency(str_contains($components, 'justify-content: center') && str_contains($components, 'text-align: center'), 'Buttons use consistent centered label alignment');
assertVisualConsistency(str_contains($components, '.status-badge') && str_contains($components, '.availability-badge') && str_contains($components, 'align-items: center'), 'Status and availability labels use centered pills');
assertVisualConsistency(str_contains($notifications, '.notification-item'), 'Notification stylesheet contains notification components');
assertVisualConsistency(!str_contains($notifications, '.locations-page'), 'Notification stylesheet contains no misplaced location styles');
assertVisualConsistency(str_contains($locations, '.locations-page') && str_contains($locations, '.location-description'), 'Location styles remain in location stylesheet');

assertVisualConsistency(str_contains($appLayout, 'bootstrap@5.3.8'), 'Application layout uses Bootstrap 5.3.8');
assertVisualConsistency(str_contains($adminLayout, 'bootstrap@5.3.8'), 'Administration layout uses Bootstrap 5.3.8');
assertVisualConsistency(!str_contains($adminLayout, 'bootstrap@5.3.3'), 'Administration layout has no outdated Bootstrap reference');
assertVisualConsistency(str_contains($adminLayout, '/assets/css/app.css'), 'Administration layout loads application stylesheet');
assertVisualConsistency(str_contains($adminLayout, '/assets/css/components.css'), 'Administration layout loads component stylesheet');
assertVisualConsistency(strpos($adminLayout, '/assets/css/app.css') < strpos($adminLayout, '/assets/css/components.css'), 'Admin stylesheets load in correct order');
assertVisualConsistency(str_contains($adminLayout, 'id="adminNavigation"'), 'Admin navigation collapse target is preserved');
foreach (['/admin/users', '/admin/roles', '/admin/policies', '/admin/audit-logs', '/time-slots', '/dashboard'] as $path) {
    assertVisualConsistency(str_contains($adminLayout, $path), "Admin navigation preserves {$path}");
}
assertVisualConsistency(str_contains($foundation, '@media (prefers-reduced-motion: reduce)'), 'Global styles respect reduced-motion preferences');
assertVisualConsistency(str_contains($foundation, '@media (max-width: 575.98px)'), 'Global styles include mobile responsive rules');
assertVisualConsistency(str_contains($components, '@media (max-width: 575.98px)'), 'Shared components include mobile responsive rules');
foreach (['Newsreader', 'Fraunces', 'JetBrains Mono', '--app-page-bg: #faf7f2', '--app-primary: #b9664d', '@media (max-width: 767.98px)', '@media (prefers-reduced-motion: reduce)'] as $needle) {
    assertVisualConsistency(str_contains($theme, $needle), "Theme includes {$needle}");
}

echo 'All visual consistency tests passed.' . PHP_EOL;
