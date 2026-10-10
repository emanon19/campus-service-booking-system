<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');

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

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES,
    'UTF-8'
);
?>

<header class="app-header">
    <nav
        class="navbar navbar-expand-lg bg-white border-bottom"
        aria-label="Main navigation"
    >
        <div class="container-fluid app-content">
            <a
                class="navbar-brand fw-semibold"
                href="<?= $escape($baseUrl . '/') ?>"
            >
                Campus Booking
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
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a
                            class="nav-link"
                            href="<?= $escape($baseUrl . '/') ?>"
                        >
                            Home
                        </a>
                    </li>

                    <?php if ($isAuthenticated): ?>
                        <li class="nav-item">
                            <a
                                class="nav-link"
                                href="<?= $escape($baseUrl . '/resources') ?>"
                            >
                                Resources
                            </a>
                        </li>

                        <li class="nav-item">
                            <a
                                class="nav-link"
                                href="<?= $escape($baseUrl . '/bookings') ?>"
                            >
                                Bookings
                            </a>
                        </li>

                        <li class="nav-item">
                            <a
                                class="nav-link"
                                href="<?= $escape($baseUrl . '/approvals') ?>"
                            >
                                Approvals
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <?php if ($isAuthenticated): ?>
                    <div class="dropdown notification-dropdown">
                        <button
                            class="btn btn-light position-relative notification-dropdown-toggle"
                            id="notificationDropdownToggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="Notifications"
                        >
                            <span aria-hidden="true">&#128276;</span>
                            <span class="ms-1 d-none d-sm-inline">
                                Notifications
                            </span>

                            <span
                                id="notificationUnreadBadge"
                                class="badge rounded-pill bg-danger notification-unread-badge"
                                hidden
                                aria-live="polite"
                            >0</span>
                        </button>

                        <div
                            class="dropdown-menu dropdown-menu-end notification-dropdown-menu p-0"
                            aria-labelledby="notificationDropdownToggle"
                        >
                            <div class="notification-dropdown-header">
                                <div>
                                    <strong>Notifications</strong>
                                    <div class="small text-muted">
                                        Your latest updates
                                    </div>
                                </div>

                                <a
                                    class="small"
                                    href="<?= $escape($baseUrl . '/notifications') ?>"
                                >
                                    View all
                                </a>
                            </div>

                            <div
                                id="notificationDropdownContent"
                                class="notification-dropdown-content"
                                aria-live="polite"
                            >
                                <div class="notification-state">
                                    <span
                                        class="spinner-border spinner-border-sm"
                                        role="status"
                                    ></span>
                                    <span>Loading notifications…</span>
                                </div>
                            </div>

                            <div class="notification-dropdown-footer">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-link text-decoration-none"
                                    data-notifications-mark-all
                                >
                                    Mark all as read
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a
                        class="btn btn-primary"
                        href="<?= $escape($baseUrl . '/login') ?>"
                    >
                        Sign in
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>