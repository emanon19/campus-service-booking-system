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

$themePath = $projectRoot . '/public/assets/css/theme.css';
$loginPath = $projectRoot . '/resources/views/auth/login.php';
$authLayoutPath = $projectRoot . '/resources/views/layouts/auth.php';
$adminLayoutPath = $projectRoot . '/resources/views/layouts/admin.php';
$navbarPath = $projectRoot . '/resources/views/components/navbar.php';
$appLayoutPath = $projectRoot . '/resources/views/layouts/app.php';
$loginScriptPath = $projectRoot . '/public/assets/js/pages/auth/login.js';

foreach ([
    $themePath,
    $loginPath,
    $authLayoutPath,
    $adminLayoutPath,
    $navbarPath,
    $appLayoutPath,
    $loginScriptPath,
] as $path) {
    assertPhase241(
        is_file($path),
        'Required UI file exists: ' . str_replace($projectRoot . '/', '', $path)
    );
}

$theme = file_get_contents($themePath);
$login = file_get_contents($loginPath);
$authLayout = file_get_contents($authLayoutPath);
$adminLayout = file_get_contents($adminLayoutPath);
$navbar = file_get_contents($navbarPath);
$appLayout = file_get_contents($appLayoutPath);
$loginScript = file_get_contents($loginScriptPath);

assertPhase241(
    str_contains($theme, '--app-page-bg: #faf7f2')
        && str_contains($theme, '--app-primary: #b9664d'),
    'Warm neutral and terracotta design tokens are defined'
);

assertPhase241(
    str_contains($theme, '.auth-page')
        && str_contains($theme, '.auth-card')
        && str_contains($theme, '.auth-submit'),
    'Authentication page has dedicated responsive styles'
);

assertPhase241(
    str_contains($login, 'id="login-form"')
        && str_contains($login, 'id="email"')
        && str_contains($login, 'id="password"')
        && str_contains($login, 'id="login-submit"'),
    'Login form preserves IDs used by the existing JavaScript'
);

assertPhase241(
    str_contains($login, '/api/auth/login')
        && str_contains($login, 'Csrf::token()')
        && str_contains($login, '/assets/js/pages/auth/login.js'),
    'Login keeps the existing API, CSRF token, and login script'
);

assertPhase241(
    str_contains($loginScript, 'App.Core.Ajax.post')
        && str_contains($loginScript, 'App.Core.Response.handle'),
    'Login continues using the shared AJAX and response handlers'
);

assertPhase241(
    str_contains($authLayout, '/assets/css/theme.css')
        && str_contains($authLayout, '<?= $content ?>'),
    'Reusable authentication layout loads the theme and renders content'
);

assertPhase241(
    str_contains($adminLayout, '/assets/css/theme.css')
        && str_contains($adminLayout, '/admin/users')
        && str_contains($adminLayout, '/admin/roles')
        && str_contains($adminLayout, '/admin/policies')
        && str_contains($adminLayout, '/admin/audit-logs')
        && str_contains($adminLayout, '/time-slots'),
    'Administrator layout applies the theme and preserves navigation routes'
);

assertPhase241(
    str_contains($navbar, 'id="notificationDropdownToggle"')
        && str_contains($navbar, 'id="notificationUnreadBadge"')
        && str_contains($navbar, 'id="notificationDropdownContent"')
        && str_contains($navbar, 'data-notifications-mark-all'),
    'Navbar preserves notification integration hooks'
);

assertPhase241(
    str_contains($appLayout, '/assets/css/theme.css'),
    'Main application layout loads the theme stylesheet'
);

assertPhase241(
    str_contains($theme, '@media (max-width: 767.98px)')
        && str_contains($theme, '@media (prefers-reduced-motion: reduce)'),
    'Theme includes mobile and reduced-motion support'
);

fwrite(STDOUT, 'All Phase 24.1 UI tests passed.' . PHP_EOL);