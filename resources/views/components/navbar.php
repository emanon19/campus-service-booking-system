<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$csrfToken = is_string($csrfToken ?? null) && $csrfToken !== ''
    ? $csrfToken
    : \App\Core\Csrf::token();

$isAdminLayout = (bool) ($isAdminLayout ?? false);

$sessionUserId = \App\Core\Session::get('auth.user_id')
    ?? $_SESSION['user_id']
    ?? $_SESSION['user']['id']
    ?? $_SESSION['auth']['user_id']
    ?? $_SESSION['auth']['id']
    ?? null;

$isAuthenticated = (
    (is_int($sessionUserId) || (
        is_string($sessionUserId)
        && ctype_digit($sessionUserId)
    ))
    && (int) $sessionUserId > 0
);

$roleValues = [
    \App\Core\Session::get('auth.role'),
    \App\Core\Session::get('auth.roles'),
    \App\Core\Session::get('user.role'),
    \App\Core\Session::get('user.roles'),
    $_SESSION['role'] ?? null,
    $_SESSION['roles'] ?? null,
    $_SESSION['user']['role'] ?? null,
    $_SESSION['user']['roles'] ?? null,
    $_SESSION['auth']['role'] ?? null,
    $_SESSION['auth']['roles'] ?? null,
    $_SESSION['auth']['user']['role'] ?? null,
    $_SESSION['auth']['user']['roles'] ?? null,
];

$normalizedRoles = [];

$collectRoles = static function (mixed $value) use (&$collectRoles, &$normalizedRoles): void {
    if (is_string($value)) {
        $role = strtolower(trim($value));

        if ($role !== '') {
            $normalizedRoles[] = $role;
        }

        return;
    }

    if (is_object($value)) {
        $value = (array) $value;
    }

    if (!is_array($value)) {
        return;
    }

    foreach (['name', 'slug', 'role', 'role_name'] as $key) {
        if (isset($value[$key]) && is_string($value[$key])) {
            $normalizedRoles[] = strtolower(trim($value[$key]));
        }
    }

    foreach ($value as $key => $item) {
        if (is_int($key)) {
            $collectRoles($item);
        }
    }
};

foreach ($roleValues as $roleValue) {
    $collectRoles($roleValue);
}

$normalizedRoles = array_values(array_unique($normalizedRoles));

$isAdmin = $isAdminLayout || in_array('admin', $normalizedRoles, true)
    || in_array('administrator', $normalizedRoles, true);

$isSupervisor = in_array('supervisor', $normalizedRoles, true);

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES,
    'UTF-8'
);
?>

<header class="app-header">
    <nav class="navbar navbar-expand-lg border-bottom" aria-label="Main navigation">
        <div class="container-fluid app-content">
            <a
                class="navbar-brand fw-semibold"
                href="<?= $escape($baseUrl . ($isAuthenticated ? '/dashboard' : '/')) ?>"
            >
                Campus Booking
                <?php if ($isAdmin): ?>
                    <span class="badge rounded-pill text-bg-light">Admin</span>
                <?php elseif ($isSupervisor): ?>
                    <span class="badge rounded-pill text-bg-light">Supervisor</span>
                <?php endif; ?>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavigation"
                aria-controls="mainNavigation"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavigation">
                <ul class="navbar-nav me-auto align-items-lg-center">
                    <?php if (!$isAuthenticated): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/') ?>">Home</a>
                        </li>
                    <?php elseif ($isAdmin): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/dashboard') ?>">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/bookings') ?>">Bookings</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/approvals') ?>">Approvals</a>
                        </li>

                        <li class="nav-item dropdown">
                            <a
                                class="nav-link dropdown-toggle"
                                href="#"
                                id="resourceManagementDropdown"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                Resource Management
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="resourceManagementDropdown">
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/resources') ?>">Resources</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/resource-types') ?>">Resource Types</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/locations') ?>">Locations</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/time-slots') ?>">Time Slots</a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item dropdown">
                            <a
                                class="nav-link dropdown-toggle"
                                href="#"
                                id="systemAdministrationDropdown"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                System Administration
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="systemAdministrationDropdown">
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/admin/policies') ?>">Policies</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/admin/users') ?>">Users</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/admin/roles') ?>">Roles</a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/admin/audit-logs') ?>">Audit Logs</a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/reports') ?>">Reports</a>
                        </li>
                    <?php else: ?>
                        <?php if (!$isSupervisor): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= $escape($baseUrl . '/') ?>">Home</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/dashboard') ?>">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/resources') ?>">Find Resources</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/bookings') ?>">My Bookings</a>
                        </li>

                        <?php if ($isSupervisor): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= $escape($baseUrl . '/approvals') ?>">Approvals</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($isAuthenticated): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= $escape($baseUrl . '/notifications') ?>">Notifications</a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="navbar-actions d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($isAuthenticated): ?>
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
                                    <a href="<?= $escape($baseUrl . '/notifications') ?>">View all</a>
                                </div>
                            </div>
                        </div>

                        <div class="dropdown">
                            <button
                                class="btn btn-outline-secondary dropdown-toggle"
                                type="button"
                                id="accountDropdownToggle"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                Account
                            </button>

                            <ul
                                class="dropdown-menu dropdown-menu-end"
                                aria-labelledby="accountDropdownToggle"
                            >
                                <li>
                                    <a class="dropdown-item" href="<?= $escape($baseUrl . '/notifications') ?>">
                                        My Notifications
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li class="px-3 py-1">
                                    <button
                                        class="btn btn-outline-danger w-100"
                                        type="button"
                                        data-logout-button
                                        data-logout-url="<?= $escape($baseUrl . '/api/auth/logout') ?>"
                                        data-login-url="<?= $escape($baseUrl . '/login') ?>"
                                        data-csrf-token="<?= $escape($csrfToken) ?>"
                                    >
                                        <span data-logout-label>Log out</span>
                                        <span
                                            class="spinner-border spinner-border-sm ms-1 d-none"
                                            data-logout-spinner
                                            aria-hidden="true"
                                        ></span>
                                    </button>
                                </li>
                                <li>
                                    <p
                                        class="small text-danger px-3 mb-1 mt-2"
                                        data-logout-error
                                        role="alert"
                                        hidden
                                    ></p>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-primary" href="<?= $escape($baseUrl . '/login') ?>">Sign in</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>