<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES,
    'UTF-8'
);
?>

<section
    class="notifications-page"
    data-notifications-page
    data-api-url="<?= htmlspecialchars(rtrim($baseUrl, '/'), ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="mb-1">Notifications</h1>
            <p class="text-muted mb-0">
                Stay up to date with your bookings and campus resources.
            </p>
        </div>

        <button
            type="button"
            class="btn btn-outline-primary"
            data-notifications-mark-all
        >
            Mark all as read
        </button>
    </div>

    <div class="notification-summary card border-0 shadow-sm mb-3">
        <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div>
                <div class="text-muted small">Unread notifications</div>
                <div
                    class="notification-unread-total"
                    data-notifications-unread-total
                    aria-live="polite"
                >—</div>
            </div>

            <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-notifications-refresh
            >
                Refresh
            </button>
        </div>
    </div>

    <div
        class="alert alert-danger"
        data-notifications-error
        role="alert"
        hidden
    ></div>

    <div class="card border-0 shadow-sm">
        <div
            class="notification-list"
            data-notifications-list
            aria-live="polite"
            aria-busy="true"
        >
            <div class="notification-state">
                <span class="spinner-border spinner-border-sm" role="status"></span>
                <span>Loading notifications…</span>
            </div>
        </div>

        <div
            class="notification-pagination border-top"
            data-notifications-pagination
            hidden
        >
            <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-notifications-previous
                disabled
            >
                Previous
            </button>

            <span data-notifications-page-label>Page 1</span>

            <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-notifications-next
                disabled
            >
                Next
            </button>
        </div>
    </div>
</section>