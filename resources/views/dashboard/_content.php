<?php

declare(strict_types=1);

/** @var array<string, mixed> $dashboardData */

$e = static fn (mixed $value): string => htmlspecialchars(
    is_scalar($value) || $value === null ? (string) $value : '',
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$baseUrl = isset($baseUrl) && is_string($baseUrl)
    ? rtrim($baseUrl, '/')
    : '';

$data = is_array($dashboardData ?? null) ? $dashboardData : [];
$metrics = is_array($data['metrics'] ?? null) ? $data['metrics'] : [];

$dashboardRole = in_array(
    $dashboardRole ?? '',
    ['user', 'supervisor', 'admin'],
    true
) ? $dashboardRole : 'user';

$bookingCounts = is_array($metrics['bookings_by_status'] ?? null)
    ? $metrics['bookings_by_status']
    : [];

$approvalCounts = is_array($metrics['approvals_by_status'] ?? null)
    ? $metrics['approvals_by_status']
    : [];

$resourceCounts = is_array($metrics['resources'] ?? null)
    ? $metrics['resources']
    : [];

$userCounts = is_array($metrics['users'] ?? null)
    ? $metrics['users']
    : [];

$upcomingBookings = is_array($data['upcoming_bookings'] ?? null)
    ? $data['upcoming_bookings']
    : [];

$recentBookings = is_array($data['recent_bookings'] ?? null)
    ? $data['recent_bookings']
    : [];

$unreadNotifications = max(0, (int) ($metrics['unread_notifications'] ?? 0));
$pendingApprovals = max(0, (int) ($metrics['pending_approvals'] ?? 0));

$metricValue = static function (array $values, string $key): int {
    return max(0, (int) ($values[$key] ?? 0));
};

$formatDate = static function (mixed $value): string {
    if (!is_string($value) || trim($value) === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value))->format('d M Y');
    } catch (Throwable) {
        return $value;
    }
};

$formatTime = static function (mixed $value): string {
    if (!is_string($value) || trim($value) === '') {
        return '';
    }

    if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value) === 1) {
        return substr($value, 0, 5);
    }

    try {
        return (new DateTimeImmutable($value))->format('H:i');
    } catch (Throwable) {
        return $value;
    }
};

$statusClass = static function (mixed $status): string {
    return match (strtolower((string) $status)) {
        'approved', 'completed', 'active', 'available' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'rejected', 'cancelled', 'inactive', 'unavailable' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
};

$renderBookingTable = static function (
    array $bookings,
    string $tableName
) use ($e, $formatDate, $formatTime, $statusClass): void {
    $bookings = array_values(array_filter($bookings, 'is_array'));

    echo '<div data-dashboard-table="' . $e($tableName) . '">';

    if ($bookings === []) {
        echo '<div class="dashboard-empty" data-dashboard-empty>';
        echo '<span class="dashboard-empty-icon" aria-hidden="true">—</span>';
        echo '<p class="mb-1 fw-semibold">Nothing to show yet</p>';
        echo '<p class="mb-0 text-body-secondary small">Bookings will appear here when available.</p>';
        echo '</div></div>';

        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle mb-0">';
    echo '<thead><tr>';
    echo '<th scope="col">Resource</th>';
    echo '<th scope="col">Date</th>';
    echo '<th scope="col">Time</th>';
    echo '<th scope="col">Status</th>';
    echo '<th scope="col">Purpose</th>';
    echo '</tr></thead><tbody data-dashboard-rows>';

    foreach ($bookings as $booking) {
        $startTime = $formatTime($booking['start_time'] ?? null);
        $endTime = $formatTime($booking['end_time'] ?? null);

        if ($startTime !== '' && $endTime !== '') {
            $time = $startTime . ' – ' . $endTime;
        } else {
            $time = $startTime !== '' ? $startTime : $endTime;
        }

        $status = (string) ($booking['status'] ?? 'unknown');

        echo '<tr data-booking-id="' . $e($booking['booking_id'] ?? '') . '">';
        echo '<td><span class="fw-semibold">'
            . $e($booking['resource_name'] ?? 'Unknown resource')
            . '</span></td>';
        echo '<td class="text-nowrap">' . $e($formatDate($booking['slot_date'] ?? null)) . '</td>';
        echo '<td class="text-nowrap">' . $e($time !== '' ? $time : '—') . '</td>';
        echo '<td><span class="badge ' . $e($statusClass($status)) . '">'
            . $e(ucfirst($status))
            . '</span></td>';
        echo '<td class="dashboard-purpose">'
            . $e($booking['purpose'] ?? '—')
            . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div></div>';
};

$pageTitles = [
    'user' => 'My dashboard',
    'supervisor' => 'Supervisor dashboard',
    'admin' => 'Admin dashboard',
];

$pageDescriptions = [
    'user' => 'Your bookings, upcoming reservations and notifications in one place.',
    'supervisor' => 'Review pending approvals and keep track of recent decisions.',
    'admin' => 'An overview of bookings, resources, users and approval activity.',
];

$metricValues = [
    'total' => array_sum(array_map(
        static fn (mixed $value): int => max(0, (int) $value),
        $bookingCounts
    )),
    'pending' => $metricValue($bookingCounts, 'pending'),
    'approved' => $metricValue($bookingCounts, 'approved'),
    'rejected' => $metricValue($bookingCounts, 'rejected'),
    'cancelled' => $metricValue($bookingCounts, 'cancelled'),
    'completed' => $metricValue($bookingCounts, 'completed'),
    'pending_approvals' => $pendingApprovals,
    'unread_notifications' => $unreadNotifications,
    'total_resources' => $metricValue($resourceCounts, 'total'),
    'active_resources' => $metricValue($resourceCounts, 'active'),
    'inactive_resources' => $metricValue($resourceCounts, 'inactive'),
];

$bookingCardDefinitions = [
    'user' => [
        ['label' => 'Total bookings', 'key' => 'total', 'tone' => 'primary', 'hint' => 'All your bookings'],
        ['label' => 'Pending', 'key' => 'pending', 'tone' => 'warning', 'hint' => 'Awaiting a decision'],
        ['label' => 'Approved', 'key' => 'approved', 'tone' => 'success', 'hint' => 'Confirmed bookings'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'tone' => 'neutral', 'hint' => 'Updates to review'],
    ],
    'supervisor' => [
        ['label' => 'Pending approvals', 'key' => 'pending_approvals', 'tone' => 'warning', 'hint' => 'Require your attention'],
        ['label' => 'Approved bookings', 'key' => 'approved', 'tone' => 'success', 'hint' => 'Approved requests'],
        ['label' => 'Rejected bookings', 'key' => 'rejected', 'tone' => 'danger', 'hint' => 'Rejected requests'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'tone' => 'neutral', 'hint' => 'Updates to review'],
    ],
    'admin' => [
        ['label' => 'Total bookings', 'key' => 'total', 'tone' => 'primary', 'hint' => 'Across the system'],
        ['label' => 'Pending approvals', 'key' => 'pending_approvals', 'tone' => 'warning', 'hint' => 'Require attention'],
        ['label' => 'Total resources', 'key' => 'total_resources', 'tone' => 'success', 'hint' => 'Registered resources'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'tone' => 'neutral', 'hint' => 'Updates to review'],
    ],
];

$bookingCardDefinitions = $bookingCardDefinitions[$dashboardRole];
?>

<style>
    .dashboard-page {
        --dashboard-accent: var(--app-primary, #b9664d);
        --dashboard-line: var(--app-border-subtle, #f0e9e0);
    }

    .dashboard-page .dashboard-heading {
        font-family: var(--app-display-font-family, Georgia, serif);
        font-size: clamp(1.8rem, 3vw, 2.45rem);
        font-weight: 500;
        letter-spacing: -.035em;
        line-height: 1.12;
    }

    .dashboard-page .dashboard-intro {
        max-width: 42rem;
        color: var(--app-text-muted);
    }

    .dashboard-page .dashboard-section {
        margin-bottom: 1.5rem;
        overflow: hidden;
        border: 1px solid var(--dashboard-line) !important;
        border-radius: var(--app-radius-lg, 22px);
        box-shadow: var(--app-shadow-sm, 0 3px 12px rgb(61 45 32 / 5%)) !important;
    }

    .dashboard-page .dashboard-section > .card-header {
        padding: 1rem 1.25rem;
        background: var(--app-surface, #fffdf9) !important;
        border-bottom: 1px solid var(--dashboard-line);
    }

    .dashboard-page .dashboard-section > .card-body {
        background: var(--app-surface, #fffdf9);
    }

    .dashboard-page .dashboard-section-title {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 500;
    }

    .dashboard-page .dashboard-metric {
        position: relative;
        height: 100%;
        overflow: hidden;
        border: 1px solid var(--dashboard-line) !important;
        border-radius: var(--app-radius-lg, 22px);
        background: var(--app-surface, #fffdf9);
        box-shadow: var(--app-shadow-sm, 0 3px 12px rgb(61 45 32 / 5%));
    }

    .dashboard-page .dashboard-metric::before {
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: var(--metric-accent, var(--dashboard-accent));
        content: "";
    }

    .dashboard-page .dashboard-metric--primary {
        --metric-accent: var(--app-primary, #b9664d);
    }

    .dashboard-page .dashboard-metric--warning {
        --metric-accent: #c28b39;
    }

    .dashboard-page .dashboard-metric--success {
        --metric-accent: #548267;
    }

    .dashboard-page .dashboard-metric--danger {
        --metric-accent: #b95348;
    }

    .dashboard-page .dashboard-metric--neutral {
        --metric-accent: #8a8177;
    }

    .dashboard-page .dashboard-metric .card-body {
        padding: 1.15rem 1.2rem 1.1rem 1.4rem;
    }

    .dashboard-page .dashboard-metric-label {
        color: var(--app-text-muted);
        font-size: .9rem;
        font-weight: 600;
    }

    .dashboard-page .dashboard-metric-value {
        margin-top: .45rem;
        color: var(--app-text);
        font-family: var(--app-display-font-family, Georgia, serif);
        font-size: clamp(2rem, 3vw, 2.55rem);
        font-weight: 500;
        letter-spacing: -.04em;
        line-height: 1.1;
        overflow-wrap: anywhere;
    }

    .dashboard-page .dashboard-metric-hint {
        margin-top: .55rem;
        color: var(--app-text-muted);
        font-size: .82rem;
    }

    .dashboard-page .dashboard-quick-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .6rem;
    }

    .dashboard-page .dashboard-empty {
        padding: 2.5rem 1rem;
        text-align: center;
    }

    .dashboard-page .dashboard-empty-icon {
        display: inline-flex;
        width: 2.5rem;
        height: 2.5rem;
        align-items: center;
        justify-content: center;
        margin-bottom: .7rem;
        color: var(--app-primary);
        background: var(--app-page-bg, #faf7f2);
        border-radius: 50%;
        font-size: 1.25rem;
    }

    .dashboard-page .dashboard-purpose {
        min-width: 10rem;
        max-width: 22rem;
        overflow-wrap: anywhere;
    }

    .dashboard-page .dashboard-status-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: .75rem;
    }

    .dashboard-page .dashboard-status-item {
        padding: .9rem;
        background: var(--app-page-bg, #faf7f2);
        border: 1px solid var(--dashboard-line);
        border-radius: var(--app-radius-md, 14px);
    }

    .dashboard-page .dashboard-status-value {
        margin-top: .25rem;
        font-size: 1.4rem;
        font-weight: 600;
        line-height: 1.2;
    }

    .dashboard-page .dashboard-admin-links {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .75rem;
    }

    .dashboard-page .dashboard-admin-link {
        display: flex;
        min-height: 4rem;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .85rem 1rem;
        color: var(--app-text);
        background: var(--app-surface, #fffdf9);
        border: 1px solid var(--dashboard-line);
        border-radius: var(--app-radius-md, 14px);
        font-weight: 600;
        text-decoration: none;
        transition: border-color var(--app-transition, 160ms ease), background-color var(--app-transition, 160ms ease);
    }

    .dashboard-page .dashboard-admin-link:hover {
        color: var(--app-primary-hover, #9f503a);
        background: var(--app-page-bg, #faf7f2);
        border-color: var(--app-primary, #b9664d);
    }

    .dashboard-page .dashboard-admin-link span:last-child {
        color: var(--app-primary);
        font-size: 1.1rem;
    }

    .dashboard-page .dashboard-section .table thead th {
        padding-top: .9rem;
        padding-bottom: .9rem;
    }

    .dashboard-page .dashboard-section .table tbody td {
        padding-top: .85rem;
        padding-bottom: .85rem;
    }

    .dashboard-page [data-dashboard-status]:empty {
        display: none;
    }

    @media (max-width: 767.98px) {
        .dashboard-page .dashboard-status-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-page .dashboard-admin-links {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .dashboard-page .dashboard-section > .card-header {
            padding: .9rem 1rem;
        }

        .dashboard-page .dashboard-metric .card-body {
            padding: 1rem 1rem 1rem 1.2rem;
        }

        .dashboard-page .dashboard-metric-label {
            font-size: .82rem;
        }

        .dashboard-page .dashboard-metric-hint {
            font-size: .76rem;
        }

        .dashboard-page .dashboard-status-grid,
        .dashboard-page .dashboard-admin-links {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-page .dashboard-purpose {
            min-width: 8rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .dashboard-page .dashboard-admin-link {
            transition: none;
        }
    }
</style>

<div class="dashboard-page" data-dashboard-role="<?= $e($dashboardRole) ?>">
    <header class="mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <p class="text-uppercase small fw-semibold mb-2" style="letter-spacing: .1em; color: var(--app-primary);">
                    Campus Service Booking
                </p>
                <h1 class="dashboard-heading mb-2"><?= $e($pageTitles[$dashboardRole]) ?></h1>
                <p class="dashboard-intro mb-0"><?= $e($pageDescriptions[$dashboardRole]) ?></p>
                <p
                    class="small text-body-secondary mt-2 mb-0"
                    data-dashboard-status
                    role="status"
                    aria-live="polite"
                ></p>
            </div>

            <button
                type="button"
                class="btn btn-outline-secondary"
                data-dashboard-refresh
            >
                <span aria-hidden="true">↻</span>
                Refresh dashboard
            </button>
        </div>
    </header>

    <section class="row g-3 mb-4" aria-label="Dashboard summary">
        <?php foreach ($bookingCardDefinitions as $card): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="dashboard-metric dashboard-metric--<?= $e($card['tone']) ?>">
                    <div class="card-body">
                        <div class="dashboard-metric-label"><?= $e($card['label']) ?></div>
                        <div
                            class="dashboard-metric-value"
                            data-dashboard-metric="<?= $e($card['key']) ?>"
                        ><?= $e($metricValues[$card['key']] ?? 0) ?></div>
                        <div class="dashboard-metric-hint"><?= $e($card['hint']) ?></div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card dashboard-section mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="dashboard-section-title">Quick actions</h2>
                <p class="small text-body-secondary mb-0 mt-1">Jump straight to the things you need.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="dashboard-quick-actions">
                <a class="btn btn-primary" href="<?= $e($baseUrl . '/resources') ?>">
                    Browse resources
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/bookings') ?>">
                    View bookings
                </a>
                <?php if ($dashboardRole !== 'user'): ?>
                    <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/approvals') ?>">
                        Review approvals
                        <?php if ($pendingApprovals > 0): ?>
                            <span class="badge text-bg-warning ms-1"><?= $e($pendingApprovals) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= $e($baseUrl . '/notifications') ?>">
                    Notifications
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="badge text-bg-danger ms-1" data-dashboard-unread-badge><?= $e($unreadNotifications) ?></span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary ms-1<?= $unreadNotifications > 0 ? '' : ' d-none' ?>" data-dashboard-unread-badge>0</span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </section>

    <?php if ($dashboardRole === 'admin'): ?>
        <section class="card dashboard-section mb-4">
            <div class="card-header">
                <h2 class="dashboard-section-title">Resource overview</h2>
                <p class="small text-body-secondary mb-0 mt-1">Check resource availability across the system.</p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ([
                        'active_resources' => ['label' => 'Active resources', 'status' => 'active'],
                        'inactive_resources' => ['label' => 'Inactive resources', 'status' => 'inactive'],
                    ] as $key => $resource): ?>
                        <div class="col-12 col-md-6">
                            <div class="dashboard-status-item h-100">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="text-body-secondary"><?= $e($resource['label']) ?></span>
                                    <span class="badge <?= $e($statusClass($resource['status'])) ?>">
                                        <?= $e(ucfirst($resource['status'])) ?>
                                    </span>
                                </div>
                                <div class="dashboard-status-value" data-dashboard-metric="<?= $e($key) ?>">
                                    <?= $e($metricValues[$key]) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="card dashboard-section mb-4">
            <div class="card-header">
                <h2 class="dashboard-section-title">User overview</h2>
                <p class="small text-body-secondary mb-0 mt-1">Accounts by role.</p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ([
                        'total' => 'Total users',
                        'regular_users' => 'Regular users',
                        'supervisors' => 'Supervisors',
                        'administrators' => 'Administrators',
                    ] as $key => $label): ?>
                        <div class="col-6 col-xl-3">
                            <div class="dashboard-status-item h-100">
                                <div class="text-body-secondary small"><?= $e($label) ?></div>
                                <div class="dashboard-status-value" data-dashboard-user-metric="<?= $e($key) ?>">
                                    <?= $e($metricValue($userCounts, $key)) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="card dashboard-section mb-4">
            <div class="card-header">
                <h2 class="dashboard-section-title">Administration</h2>
                <p class="small text-body-secondary mb-0 mt-1">Manage system configuration and access.</p>
            </div>
            <div class="card-body">
                <div class="dashboard-admin-links">
                    <?php foreach ([
                        ['label' => 'Manage resources', 'url' => '/resources'],
                        ['label' => 'Resource types', 'url' => '/resource-types'],
                        ['label' => 'Locations', 'url' => '/locations'],
                        ['label' => 'Time slots', 'url' => '/time-slots'],
                        ['label' => 'Policies', 'url' => '/admin/policies'],
                        ['label' => 'Users', 'url' => '/admin/users'],
                        ['label' => 'Roles', 'url' => '/admin/roles'],
                        ['label' => 'Audit logs', 'url' => '/admin/audit-logs'],
                        ['label' => 'Reports', 'url' => '/reports'],
                    ] as $link): ?>
                        <a class="dashboard-admin-link" href="<?= $e($baseUrl . $link['url']) ?>">
                            <span><?= $e($link['label']) ?></span>
                            <span aria-hidden="true">→</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <?php require __DIR__ . '/_admin-approvals.php'; ?>
    <?php endif; ?>

    <?php if ($dashboardRole === 'supervisor'): ?>
        <section class="card dashboard-section mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="dashboard-section-title">Approval workload</h2>
                    <p class="small text-body-secondary mb-0 mt-1">Your approval activity at a glance.</p>
                </div>
                <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/approvals') ?>">
                    Manage approvals
                </a>
            </div>
            <div class="card-body">
                <div class="dashboard-status-grid">
                    <?php foreach (['pending', 'approved', 'rejected'] as $status): ?>
                        <div class="dashboard-status-item">
                            <div class="text-body-secondary small"><?= $e(ucfirst($status)) ?></div>
                            <div class="dashboard-status-value" data-dashboard-approval="<?= $e($status) ?>">
                                <?= $e($metricValue($approvalCounts, $status)) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <?php require __DIR__ . '/_supervisor-approvals.php'; ?>
    <?php endif; ?>

    <?php if ($dashboardRole === 'user'): ?>
        <section class="card dashboard-section mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="dashboard-section-title">Upcoming bookings</h2>
                    <p class="small text-body-secondary mb-0 mt-1">Your next scheduled reservations.</p>
                </div>
                <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/bookings') ?>">
                    All bookings
                </a>
            </div>
            <div class="card-body p-0">
                <?php $renderBookingTable($upcomingBookings, 'upcoming'); ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="card dashboard-section mb-0">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="dashboard-section-title">Recent bookings</h2>
                <p class="small text-body-secondary mb-0 mt-1">The latest booking activity available to you.</p>
            </div>
            <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/bookings') ?>">
                View booking history
            </a>
        </div>
        <div class="card-body p-0">
            <?php $renderBookingTable($recentBookings, 'recent'); ?>
        </div>
    </section>
</div>