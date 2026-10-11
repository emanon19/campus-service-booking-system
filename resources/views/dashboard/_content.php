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

$upcomingBookings = is_array($data['upcoming_bookings'] ?? null)
    ? $data['upcoming_bookings']
    : [];

$recentBookings = is_array($data['recent_bookings'] ?? null)
    ? $data['recent_bookings']
    : [];

$unreadNotifications = (int) ($metrics['unread_notifications'] ?? 0);
$pendingApprovals = (int) ($metrics['pending_approvals'] ?? 0);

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
        'approved', 'completed' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'rejected', 'cancelled' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
};

$renderBookingTable = static function (
    array $bookings,
    string $tableName
) use ($e, $formatDate, $formatTime, $statusClass): void {
    echo '<div data-dashboard-table="' . $e($tableName) . '">';

    if ($bookings === []) {
        echo '<div class="text-center text-body-secondary py-4"'
            . ' data-dashboard-empty>'
            . 'No bookings to display.'
            . '</div></div>';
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
        if (!is_array($booking)) {
            continue;
        }

        $resource = $booking['resource_name'] ?? 'Unknown resource';
        $date = $booking['slot_date'] ?? null;
        $startTime = $booking['start_time'] ?? null;
        $endTime = $booking['end_time'] ?? null;
        $status = $booking['status'] ?? 'unknown';
        $purpose = $booking['purpose'] ?? '—';

        $time = trim(
            $formatTime($startTime)
            . (
                $startTime !== null && $endTime !== null
                    ? ' – '
                    : ''
            )
            . $formatTime($endTime)
        );

        echo '<tr data-booking-id="' . $e($booking['booking_id'] ?? '') . '">';
        echo '<td>' . $e($resource) . '</td>';
        echo '<td>' . $e($formatDate($date)) . '</td>';
        echo '<td>' . $e($time !== '' ? $time : '—') . '</td>';
        echo '<td><span class="badge ' . $e($statusClass($status)) . '">'
            . $e(ucfirst((string) $status))
            . '</span></td>';
        echo '<td>' . $e($purpose) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div></div>';
};

$pageTitles = [
    'user' => 'My Dashboard',
    'supervisor' => 'Supervisor Dashboard',
    'admin' => 'Admin Dashboard',
];

$pageDescriptions = [
    'user' => 'Review your bookings and upcoming reservations.',
    'supervisor' => 'Review assigned booking approvals and recent activity.',
    'admin' => 'Monitor bookings, resources, and approval activity.',
];

$pageTitle = $pageTitles[$dashboardRole];
$pageDescription = $pageDescriptions[$dashboardRole];

$bookingCardDefinitions = [
    'user' => [
        ['label' => 'Total bookings', 'key' => 'total', 'class' => 'primary'],
        ['label' => 'Pending', 'key' => 'pending', 'class' => 'warning'],
        ['label' => 'Approved', 'key' => 'approved', 'class' => 'success'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'class' => 'secondary'],
    ],
    'supervisor' => [
        ['label' => 'Pending approvals', 'key' => 'pending_approvals', 'class' => 'warning'],
        ['label' => 'Approved bookings', 'key' => 'approved', 'class' => 'success'],
        ['label' => 'Rejected bookings', 'key' => 'rejected', 'class' => 'danger'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'class' => 'secondary'],
    ],
    'admin' => [
        ['label' => 'Total bookings', 'key' => 'total', 'class' => 'primary'],
        ['label' => 'Pending approvals', 'key' => 'pending_approvals', 'class' => 'warning'],
        ['label' => 'Total resources', 'key' => 'total_resources', 'class' => 'success'],
        ['label' => 'Unread notifications', 'key' => 'unread_notifications', 'class' => 'secondary'],
    ],
];

$metricValues = [
    'total' => array_sum($bookingCounts),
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

$bookingCardDefinitions = $bookingCardDefinitions[$dashboardRole];
?>

<div class="dashboard-page" data-dashboard-role="<?= $e($dashboardRole) ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= $e($pageTitle) ?></h1>
            <p class="text-body-secondary mb-0"><?= $e($pageDescription) ?></p>
            <p
                class="small text-body-secondary mt-2 mb-0"
                data-dashboard-status
                role="status"
                aria-live="polite"
            ></p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button
                type="button"
                class="btn btn-outline-primary"
                data-dashboard-refresh
            >
                Refresh dashboard
            </button>

            <a class="btn btn-primary" href="<?= $e($baseUrl . '/resources') ?>">
                Browse resources to book
            </a>

            <a class="btn btn-outline-secondary" href="<?= $e($baseUrl . '/notifications') ?>">
                Notifications
                <span
                    class="badge text-bg-danger ms-1<?= $unreadNotifications > 0 ? '' : ' d-none' ?>"
                    data-dashboard-unread-badge
                ><?= $e($unreadNotifications) ?></span>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($bookingCardDefinitions as $card): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-body-secondary small mb-2">
                            <?= $e($card['label']) ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span
                                class="display-6 fw-semibold"
                                data-dashboard-metric="<?= $e($card['key']) ?>"
                            ><?= $e($metricValues[$card['key']] ?? 0) ?></span>
                            <span class="badge text-bg-<?= $e($card['class']) ?>">
                                <?= $e(ucfirst($card['class'])) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0">Booking status summary</h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach (['pending', 'approved', 'rejected', 'cancelled', 'completed'] as $status): ?>
                    <div class="col-6 col-md">
                        <div class="text-body-secondary small">
                            <?= $e(ucfirst($status)) ?>
                        </div>
                        <div
                            class="h4 mb-0"
                            data-dashboard-metric="<?= $e($status) ?>"
                        ><?= $e($metricValues[$status]) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if ($dashboardRole === 'admin'): ?>
        <div class="row g-3 mb-4">
            <?php foreach ([
                'active_resources' => 'Active resources',
                'inactive_resources' => 'Inactive resources',
                'completed' => 'Completed bookings',
            ] as $key => $label): ?>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-body-secondary small"><?= $e($label) ?></div>
                            <div class="h3 mb-0" data-dashboard-metric="<?= $e($key) ?>">
                                <?= $e($metricValues[$key]) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

                <?php
        $userCounts = is_array($metrics['users'] ?? null)
            ? $metrics['users']
            : [];
        ?>

        <div class="row g-3 mb-4">
            <?php foreach ([
                'total' => 'Total users',
                'regular_users' => 'Regular users',
                'supervisors' => 'Supervisors',
                'administrators' => 'Administrators',
            ] as $key => $label): ?>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="text-body-secondary small">
                                <?= $e($label) ?>
                            </div>
                            <div
                                class="h3 mb-0"
                                data-dashboard-user-metric="<?= $e($key) ?>"
                            ><?= $e($metricValue($userCounts, $key)) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-body">
                <h2 class="h5 mb-0">Administration</h2>
            </div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/resources') ?>">
                    Manage resources
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/resource-types') ?>">
                    Resource types
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/locations') ?>">
                    Locations
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/time-slots') ?>">
                    Time slots
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/admin/policies') ?>">
                    Policies
                </a>
                <a class="btn btn-outline-primary" href="<?= $e($baseUrl . '/admin/audit-logs') ?>">
                    Audit logs
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($dashboardRole === 'admin'): ?>
        <?php require __DIR__ . '/_admin-approvals.php'; ?>
    <?php endif; ?>

    <?php if ($dashboardRole === 'supervisor' || $dashboardRole === 'admin'): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-body d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Approval workload</h2>
                <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/approvals') ?>">
                    View approvals
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach (['pending', 'approved', 'rejected'] as $status): ?>
                        <div class="col-6 col-md-4">
                            <div class="text-body-secondary small">
                                <?= $e(ucfirst($status)) ?> approvals
                            </div>
                            <div class="h4 mb-0" data-dashboard-approval="<?= $e($status) ?>">
                                <?= $e($metricValue($approvalCounts, $status)) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($dashboardRole === 'supervisor'): ?>
        <?php require __DIR__ . '/_supervisor-approvals.php'; ?>
    <?php endif; ?>

    <?php if ($dashboardRole === 'user'): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-body d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Upcoming bookings</h2>
                <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/bookings') ?>">
                    View booking history
                </a>
            </div>
            <div class="card-body p-0">
                <?php $renderBookingTable($upcomingBookings, 'upcoming'); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Recent bookings</h2>
            <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/bookings') ?>">
                View booking history
            </a>
        </div>
        <div class="card-body p-0">
            <?php $renderBookingTable($recentBookings, 'recent'); ?>
        </div>
    </div>
</div>