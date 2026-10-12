<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

function assertPhase241(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, "PASS: {$message}" . PHP_EOL);
}

$paths = [
    'theme' => '/public/assets/css/theme.css',
    'login' => '/resources/views/auth/login.php',
    'authLayout' => '/resources/views/layouts/auth.php',
    'adminLayout' => '/resources/views/layouts/admin.php',
    'navbar' => '/resources/views/components/navbar.php',
    'appLayout' => '/resources/views/layouts/app.php',
    'loginScript' => '/public/assets/js/pages/auth/login.js',
];
$contents = [];
foreach ($paths as $key => $relativePath) {
    $path = $projectRoot . $relativePath;
    assertPhase241(is_file($path), 'Required UI file exists: ' . ltrim($relativePath, '/'));
    $contents[$key] = file_get_contents($path);
    assertPhase241(is_string($contents[$key]), 'Required UI file is readable: ' . ltrim($relativePath, '/'));
}

assertPhase241(str_contains($contents['theme'], '--app-page-bg: #faf7f2') && str_contains($contents['theme'], '--app-primary: #b9664d'), 'Warm neutral and terracotta tokens are defined');
assertPhase241(str_contains($contents['theme'], 'Newsreader') && str_contains($contents['theme'], 'Fraunces') && str_contains($contents['theme'], 'JetBrains Mono'), 'Theme declares all three reference font families');
assertPhase241(str_contains($contents['theme'], '.auth-page') && str_contains($contents['theme'], '.auth-card') && str_contains($contents['theme'], '.auth-submit'), 'Authentication page has dedicated responsive styles');
assertPhase241(str_contains($contents['login'], 'id="login-form"') && str_contains($contents['login'], 'id="email"') && str_contains($contents['login'], 'id="password"') && str_contains($contents['login'], 'id="login-submit"'), 'Login form preserves JavaScript IDs');
assertPhase241(str_contains($contents['login'], '/api/auth/login') && str_contains($contents['login'], 'Csrf::token()') && str_contains($contents['login'], '/assets/js/pages/auth/login.js'), 'Login preserves API, CSRF token, and login script');
assertPhase241(str_contains($contents['loginScript'], 'App.Core.Ajax.post') && str_contains($contents['loginScript'], 'App.Core.Response.handle'), 'Login uses shared AJAX and response handlers');
assertPhase241(str_contains($contents['authLayout'], '/assets/css/theme.css') && str_contains($contents['authLayout'], '<?= $content ?>'), 'Reusable authentication layout loads theme and renders content');
assertPhase241(str_contains($contents['adminLayout'], '/assets/css/theme.css') && str_contains($contents['adminLayout'], '/admin/users') && str_contains($contents['adminLayout'], '/admin/roles') && str_contains($contents['adminLayout'], '/admin/policies') && str_contains($contents['adminLayout'], '/admin/audit-logs') && str_contains($contents['adminLayout'], '/time-slots'), 'Admin layout applies theme and preserves routes');
assertPhase241(str_contains($contents['navbar'], 'id="notificationDropdownToggle"') && str_contains($contents['navbar'], 'id="notificationUnreadBadge"') && str_contains($contents['navbar'], 'id="notificationDropdownContent"') && str_contains($contents['navbar'], 'data-notifications-mark-all'), 'Navbar preserves notification integration hooks');
assertPhase241(str_contains($contents['theme'], '#notificationDropdownToggle') && str_contains($contents['theme'], '#notificationUnreadBadge') && str_contains($contents['theme'], '#notificationDropdownContent'), 'Navbar notification control, unread count, and dropdown receive visible styling');
assertPhase241(str_contains($contents['theme'], 'justify-content: center') && str_contains($contents['theme'], 'min-height: 2.75rem'), 'Navbar controls have centred alignment and comfortable touch targets');
assertPhase241(str_contains($contents['theme'], '@media (max-width: 991.98px)') && str_contains($contents['theme'], '@media (max-width: 575.98px)'), 'Navbar and notification dropdown adapt to tablet and mobile layouts');
assertPhase241(str_contains($contents['appLayout'], '/assets/css/theme.css'), 'Main application layout loads theme stylesheet');
assertPhase241(str_contains($contents['theme'], '@media (max-width: 767.98px)') && str_contains($contents['theme'], '@media (prefers-reduced-motion: reduce)'), 'Theme supports mobile and reduced motion');

echo 'All Phase 24.1 UI tests passed.' . PHP_EOL;
