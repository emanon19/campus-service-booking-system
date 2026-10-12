<?php

declare(strict_types=1);

/** @var string $title */
/** @var string $baseUrl */
/** @var string $content */
/** @var array<int, string> $styles */
/** @var array<int, string> $scripts */

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$title = (string) ($title ?? 'Administration');
$content = (string) ($content ?? '');
$styles = is_array($styles ?? null) ? $styles : [];
$scripts = is_array($scripts ?? null) ? $scripts : [];

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#faf7f2">

    <title><?= $escape($title) ?> · Campus Booking</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/app.css"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/components.css"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/theme.css"
    >

    <?php foreach ($styles as $style): ?>
        <link
            rel="stylesheet"
            href="<?= $escape($baseUrl . '/' . ltrim($style, '/')) ?>"
        >
    <?php endforeach; ?>
</head>

<body>
    <header class="app-header">
        <nav class="navbar navbar-expand-lg border-bottom" aria-label="Administration navigation">
            <div class="container-fluid app-content">
                <a class="navbar-brand fw-semibold" href="<?= $escape($baseUrl . '/dashboard') ?>">
                    Campus Booking
                    <span class="badge rounded-pill text-bg-light">Admin</span>
                </a>

                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#adminNavigation"
                    aria-controls="adminNavigation"
                    aria-expanded="false"
                    aria-label="Toggle administration navigation"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="adminNavigation">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/dashboard') ?>">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/admin/users') ?>">
                                Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/admin/roles') ?>">
                                Roles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/admin/policies') ?>">
                                Policies
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/admin/audit-logs') ?>">
                                Audit logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/time-slots') ?>">
                                Time slots
                            </a>
                        </li>
                    </ul>

                    <a class="btn btn-outline-secondary" href="<?= $escape($baseUrl . '/') ?>">
                        Back to site
                    </a>
                </div>
            </div>
        </nav>
    </header>

    <main class="container-fluid app-content py-4">
        <?= $content ?>
    </main>

    <footer class="app-footer border-top mt-auto py-3">
        <div class="app-content small">
            Campus Service Booking System
        </div>
    </footer>

    <script>
        window.App = window.App || {};
        window.App.Config = window.App.Config || {};
        window.App.Config.baseUrl =
            <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
    </script>

    <script
        src="<?= $escape($baseUrl) ?>/assets/js/vendor/jquery-4.0.0.min.js"
    ></script>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/app.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/csrf.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/ajax.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/response.js"></script>

    <?php foreach ($scripts as $script): ?>
        <script
            src="<?= $escape($baseUrl . '/' . ltrim($script, '/')) ?>"
        ></script>
    <?php endforeach; ?>
</body>
</html>