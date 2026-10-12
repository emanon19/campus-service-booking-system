<?php

declare(strict_types=1);

/**
 * Administrator layout.
 *
 * @var string $title
 * @var string $baseUrl
 * @var string $content
 * @var string|null $csrfToken
 * @var array<int, string> $styles
 * @var array<int, string> $scripts
 */

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$title = (string) ($title ?? 'Administration');
$content = (string) ($content ?? '');
$csrfToken = $csrfToken ?? null;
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
    <meta name="description" content="Campus Service Booking System administration">
    <meta name="app-base-url" content="<?= $escape($baseUrl) ?>">

    <?php if (!empty($csrfToken)): ?>
        <meta name="csrf-token" content="<?= $escape((string) $csrfToken) ?>">
    <?php endif; ?>

    <title><?= $escape($title) ?> · Campus Booking</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    >
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/components.css') ?>">
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/notifications.css') ?>">

    <?php foreach ($styles as $style): ?>
        <link
            rel="stylesheet"
            href="<?= $escape($baseUrl . '/' . ltrim((string) $style, '/')) ?>"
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
                        <a class="nav-link" href="<?= $escape($baseUrl . '/resources') ?>">
                            Resources
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $escape($baseUrl . '/bookings') ?>">
                            Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $escape($baseUrl . '/approvals') ?>">
                            Approvals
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

                <div class="navbar-actions">
                    <div class="dropdown notification-dropdown">
                        <button
                            class="btn btn-light notification-dropdown-toggle"
                            id="notificationDropdownToggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-controls="notificationDropdownContent"
                            aria-label="Notifications"
                        >
                            <span class="notification-bell" aria-hidden="true">🔔</span>
                            <span class="notification-toggle-label">Notifications</span>
                            <span
                                id="notificationUnreadBadge"
                                class="badge rounded-pill notification-unread-badge d-none"
                                hidden
                                aria-live="polite"
                                aria-label="0 unread notifications"
                            >0</span>
                        </button>

                        <div
                            class="dropdown-menu dropdown-menu-end notification-dropdown-menu p-0"
                            aria-labelledby="notificationDropdownToggle"
                        >
                            <div class="notification-dropdown-header">
                                <strong class="notification-dropdown-title">Notifications</strong>
                            </div>

                            <div
                                id="notificationDropdownContent"
                                class="notification-dropdown-content"
                                aria-live="polite"
                                aria-busy="false"
                            >
                                <p class="notification-dropdown__status">
                                    Open notifications to load your updates.
                                </p>
                            </div>

                            <div class="notification-dropdown-footer">
                                <button
                                    class="btn btn-link"
                                    type="button"
                                    data-notifications-mark-all
                                >
                                    Mark all as read
                                </button>
                                <a href="<?= $escape($baseUrl . '/notifications') ?>">
                                    View all
                                </a>
                            </div>
                        </div>
                    </div>

                    <a class="btn btn-outline-secondary" href="<?= $escape($baseUrl . '/') ?>">
                        Back to site
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>

<main class="app-main">
    <div class="container-fluid app-content py-4">
        <?= $content ?>
    </div>
</main>

<footer class="app-footer border-top mt-auto py-3">
    <div class="app-content small text-center">
        Campus Service Booking System
    </div>
</footer>

<script>
    window.App = window.App || {};
    window.App.Config = window.App.Config || {};
    window.App.Config.baseUrl = <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
</script>

<script src="<?= $escape($baseUrl . '/assets/js/vendor/jquery-4.0.0.min.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/jquery.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/csrf.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/ajax.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/response.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/alert.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/loading.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/form.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/modal.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/table.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/pagination.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/pages/notifications/notifications.js') ?>"></script>

<?php foreach ($scripts as $script): ?>
    <script src="<?= $escape($baseUrl . '/' . ltrim((string) $script, '/')) ?>"></script>
<?php endforeach; ?>

<script src="<?= $escape($baseUrl . '/assets/js/app.js') ?>"></script>
</body>
</html>