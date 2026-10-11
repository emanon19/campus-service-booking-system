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

$bookingCounts = $data['booking_counts']
    ?? $data['bookings_by_status']
    ?? $data['status_counts']
    ?? [];

$approvalCounts = $data['approval_counts']
    ?? $data['approvals_by_status']
    ?? [];

$resourceCounts = $data['resource_counts'] ?? [];

$upcomingBookings = $data['upcoming_bookings'] ?? [];
$recentBookings = $data['recent_bookings'] ?? [];

$bookingCounts = is_array($bookingCounts) ? $bookingCounts : [];
$approvalCounts = is_array($approvalCounts) ? $approvalCounts : [];
$resourceCounts = is_array($resourceCounts) ? $resourceCounts : [];

$upcomingBookings = is_array($upcomingBookings) ? $upcomingBookings : [];
$recentBookings = is_array($recentBookings) ? $recentBookings : [];

$metric = static function (
    array $sources,
    array $keys,
    int $default = 0
): int {
    foreach ($sources as $source) {
        if (!is_array($source)) {
            continue;
        }

        foreach ($keys as $key) {
            if (isset($source[$key]) && is_numeric($source[$key])) {
                return (int) $source[$key];
            }
        }
    }

    return $default;
};

$totalBookings = $metric(
    [$data, $bookingCounts],
    ['total_bookings', 'total', 'all']
);

$pendingBookings = $metric(
    [$data, $bookingCounts],
    ['pending_bookings', 'pending']
);

$approvedBookings = $metric(
    [$data, $bookingCounts],
    ['approved_bookings', 'approved']
);

$rejectedBookings = $metric(
    [$data, $bookingCounts],
    ['rejected_bookings', 'rejected']
);

$cancelledBookings = $metric(
    [$data, $bookingCounts],
    ['cancelled_bookings', 'cancelled']
);

$completedBookings = $metric(
    [$data, $bookingCounts],
    ['completed_bookings', 'completed']
);

$pendingApprovals = $metric(
    [$data, $approvalCounts],
    ['pending_approvals', 'pending_approval_count', 'pending']
);

$unreadNotifications = $metric(
    [$data],
    ['unread_notifications', 'unread_notification_count']
);

$totalResources = $metric(
    [$data, $resourceCounts],
    ['total_resources', 'total']
);

$activeResources = $metric(
    [$data, $resourceCounts],
    ['active_resources', 'active']
);

$inactiveResources = $metric(
    [$data, $resourceCounts],
    ['inactive_resources', 'inactive']
);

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

$bookingValue = static function (
    array $booking,
    array $keys,
    mixed $default = null
): mixed {
    foreach ($keys as $key) {
        if (array_key_exists($key, $booking) && $booking[$key] !== null) {
            return $booking[$key];
        }
    }

    return $default;
};

$statusClass = static function (mixed $status): string {
    return match (strtolower((string) $status)) {
        'approved', 'completed', 'active' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'rejected', 'cancelled', 'inactive' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
};

$renderBookingTable = static function (
    array $bookings
) use ($e, $bookingValue, $formatDate, $formatTime, $statusClass): void {
    if ($bookings === []) {
        echo '<div class="text-center text-body-secondary py-4">'
            . 'No bookings to display.'
            . '</div>';
        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle mb-0">';
    echo '<thead><tr>';
    echo '<th scope="col">Resource</th>';
    echo '<th scope="col">Date</th>';
    echo '<th scope="col">Time</th>';
    echo '<th scope="col">Status</th>';
    echo '</tr></thead><tbody>';

    foreach ($bookings as $booking) {
        if (!is_array($booking)) {
            continue;
        }

        $resource = $bookingValue(
            $booking,
            ['resource_name', 'name'],
            null
        );

        if ($resource === null && is_array($booking['resource'] ?? null)) {
            $resource = $booking['resource']['name'] ?? null;
        }

        $date = $bookingValue(
            $booking,
            ['booking_date', 'slot_date', 'date'],
            null
        );

        $startTime = $bookingValue(
            $booking,
            ['start_time'],
            $booking['time_slot']['start_time'] ?? null
        );

        $endTime = $bookingValue(
            $booking,
            ['end_time'],
            $booking['time_slot']['end_time'] ?? null
        );

        $status = $bookingValue($booking, ['status'], 'unknown');

        $time = trim(
            $formatTime($startTime)
            . (
                $startTime !== null && $endTime !== null
                    ? ' – '
                    : ''
            )
            . $formatTime($endTime)
        );

        echo '<tr>';
        echo '<td>' . $e($resource ?? 'Unknown resource') . '</td>';
        echo '<td>' . $e($formatDate($date)) . '</td>';
        echo '<td>' . $e($time !== '' ? $time : '—') . '</td>';
        echo '<td><span class="badge '
            . $e($statusClass($status))
            . '">'
            . $e(ucfirst((string) $status))
            . '</span></td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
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

$pageTitle = $pageTitles[$dashboardRole] ?? 'Dashboard';
$pageDescription = $pageDescriptions[$dashboardRole] ?? '';
?>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= $e($pageTitle) ?></h1>
            <p class="text-body-secondary mb-0">
                <?= $e($pageDescription) ?>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-primary"
                href="<?= $e($baseUrl . '/resources') ?>"
            >
                Browse resources
            </a>

            <a
                class="btn btn-outline-secondary"
                href="<?= $e($baseUrl . '/notifications') ?>"
            >
                Notifications
                <?php if ($unreadNotifications > 0): ?>
                    <span class="badge text-bg-danger ms-1">
                        <?= $e($unreadNotifications) ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php if ($dashboardRole === 'user'): ?>
            <?php
            $cards = [
                ['label' => 'Total bookings', 'value' => $totalBookings, 'class' => 'primary'],
                ['label' => 'Pending', 'value' => $pendingBookings, 'class' => 'warning'],
                ['label' => 'Approved', 'value' => $approvedBookings, 'class' => 'success'],
                ['label' => 'Unread notifications', 'value' => $unreadNotifications, 'class' => 'secondary'],
            ];
            ?>
        <?php elseif ($dashboardRole === 'supervisor'): ?>
            <?php
            $cards = [
                ['label' => 'Pending approvals', 'value' => $pendingApprovals, 'class' => 'warning'],
                ['label' => 'Approved bookings', 'value' => $approvedBookings, 'class' => 'success'],
                ['label' => 'Rejected bookings', 'value' => $rejectedBookings, 'class' => 'danger'],
                ['label' => 'Unread notifications', 'value' => $unreadNotifications, 'class' => 'secondary'],
            ];
            ?>
        <?php else: ?>
            <?php
            $cards = [
                ['label' => 'Total bookings', 'value' => $totalBookings, 'class' => 'primary'],
                ['label' => 'Pending approvals', 'value' => $pendingApprovals, 'class' => 'warning'],
                ['label' => 'Total resources', 'value' => $totalResources, 'class' => 'success'],
                ['label' => 'Unread notifications', 'value' => $unreadNotifications, 'class' => 'secondary'],
            ];
            ?>
        <?php endif; ?>

        <?php foreach ($cards as $card): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-body-secondary small mb-2">
                            <?= $e($card['label']) ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="display-6 fw-semibold">
                                <?= $e($card['value']) ?>
                            </span>
                            <span class="badge text-bg-<?= $e($card['class']) ?>">
                                <?= $e(ucfirst($card['class'])) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($dashboardRole === 'admin'): ?>
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">Active resources</div>
                        <div class="h3 mb-0"><?= $e($activeResources) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">Inactive resources</div>
                        <div class="h3 mb-0"><?= $e($inactiveResources) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small">Completed bookings</div>
                        <div class="h3 mb-0"><?= $e($completedBookings) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($dashboardRole === 'supervisor' || $dashboardRole === 'admin'): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-body d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Approval workload</h2>
                <a
                    class="btn btn-sm btn-outline-primary"
                    href="<?= $e($baseUrl . '/booking-approvals') ?>"
                >
                    View approvals
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="text-body-secondary small">Pending</div>
                        <div class="h4 mb-0"><?= $e($pendingApprovals) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-body-secondary small">Approved</div>
                        <div class="h4 mb-0"><?= $e($approvedBookings) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-body-secondary small">Rejected</div>
                        <div class="h4 mb-0"><?= $e($rejectedBookings) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-body-secondary small">Cancelled</div>
                        <div class="h4 mb-0"><?= $e($cancelledBookings) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($dashboardRole === 'user'): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-body d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Upcoming bookings</h2>
                <a
                    class="btn btn-sm btn-outline-primary"
                    href="<?= $e($baseUrl . '/bookings') ?>"
                >
                    View my bookings
                </a>
            </div>
            <div class="card-body p-0">
                <?php $renderBookingTable($upcomingBookings); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Recent bookings</h2>
            <a
                class="btn btn-sm btn-outline-primary"
                href="<?= $e(
                    $baseUrl
                    . (
                        $dashboardRole === 'user'
                            ? '/bookings'
                            : '/booking-approvals'
                    )
                ) ?>"
            >
                View more
            </a>
        </div>
        <div class="card-body p-0">
            <?php $renderBookingTable($recentBookings); ?>
        </div>
    </div>
</div>