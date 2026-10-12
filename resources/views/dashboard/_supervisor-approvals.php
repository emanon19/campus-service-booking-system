<?php

declare(strict_types=1);

/** @var array<string, mixed> $dashboardData */
/** @var callable $e */
/** @var callable $formatDate */
/** @var callable $formatTime */
/** @var callable $statusClass */

$pendingApprovalItems = is_array(
    $dashboardData['pending_approval_items'] ?? null
) ? $dashboardData['pending_approval_items'] : [];

$recentApprovalDecisions = is_array(
    $dashboardData['recent_approval_decisions'] ?? null
) ? $dashboardData['recent_approval_decisions'] : [];

$pendingApprovalItems = array_values(array_filter(
    $pendingApprovalItems,
    'is_array'
));

$recentApprovalDecisions = array_values(array_filter(
    $recentApprovalDecisions,
    'is_array'
));

$renderApprovalTable = static function (
    array $items,
    string $tableName,
    bool $showDecision
) use ($e, $formatDate, $formatTime, $statusClass): void {
    echo '<div data-dashboard-approval-table="' . $e($tableName) . '">';

    if ($items === []) {
        echo '<div class="dashboard-empty" data-dashboard-empty>';
        echo '<span class="dashboard-empty-icon" aria-hidden="true">✓</span>';
        echo '<p class="mb-1 fw-semibold">'
            . ($showDecision ? 'No recent decisions' : 'No pending approvals')
            . '</p>';
        echo '<p class="mb-0 text-body-secondary small">'
            . ($showDecision
                ? 'Your recent approval decisions will appear here.'
                : 'There are no bookings waiting for your approval.')
            . '</p></div></div>';

        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle mb-0">';
    echo '<thead><tr>';
    echo '<th scope="col">Requester</th>';
    echo '<th scope="col">Resource</th>';
    echo '<th scope="col">Date</th>';
    echo '<th scope="col">Time</th>';
    echo '<th scope="col">Status</th>';
    echo '<th scope="col">Purpose</th>';

    if ($showDecision) {
        echo '<th scope="col">Decision date</th>';
        echo '<th scope="col">Comment</th>';
    }

    echo '</tr></thead><tbody data-dashboard-approval-rows>';

    foreach ($items as $item) {
        $status = (string) ($item['approval_status'] ?? 'unknown');
        $start = $formatTime($item['start_time'] ?? null);
        $end = $formatTime($item['end_time'] ?? null);

        if ($start !== '' && $end !== '') {
            $time = $start . ' – ' . $end;
        } else {
            $time = $start !== '' ? $start : $end;
        }

        echo '<tr data-approval-id="' . $e($item['approval_id'] ?? '') . '">';
        echo '<td>' . $e($item['requester_name'] ?? 'Unknown user') . '</td>';
        echo '<td><span class="fw-semibold">'
            . $e($item['resource_name'] ?? 'Unknown resource')
            . '</span></td>';
        echo '<td class="text-nowrap">'
            . $e($formatDate($item['slot_date'] ?? null))
            . '</td>';
        echo '<td class="text-nowrap">' . $e($time !== '' ? $time : '—') . '</td>';
        echo '<td><span class="badge ' . $e($statusClass($status)) . '">'
            . $e(ucfirst($status))
            . '</span></td>';
        echo '<td class="dashboard-purpose">' . $e($item['purpose'] ?? '—') . '</td>';

        if ($showDecision) {
            $decisionDate = $item['decided_at']
                ?? $item['approval_updated_at']
                ?? null;

            echo '<td class="text-nowrap">'
                . $e(
                    is_string($decisionDate) && trim($decisionDate) !== ''
                        ? $formatDate($decisionDate)
                        : '—'
                )
                . '</td>';

            echo '<td class="dashboard-purpose">'
                . $e($item['approval_comment'] ?? '—')
                . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table></div></div>';
};
?>

<section class="card dashboard-section mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="dashboard-section-title">Pending approvals</h2>
            <p class="small text-body-secondary mb-0 mt-1">
                Review requests assigned to you.
            </p>
        </div>
        <a class="btn btn-sm btn-primary" href="<?= $e($baseUrl . '/approvals') ?>">
            Manage approvals
            <?php if ($pendingApprovalItems !== []): ?>
                <span class="badge text-bg-light ms-1"><?= $e(count($pendingApprovalItems)) ?></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="card-body p-0">
        <?php $renderApprovalTable($pendingApprovalItems, 'pending', false); ?>
    </div>
</section>

<section class="card dashboard-section mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="dashboard-section-title">Recent approval decisions</h2>
            <p class="small text-body-secondary mb-0 mt-1">
                A record of your recent approval activity.
            </p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="<?= $e($baseUrl . '/approvals') ?>">
            View all approvals
        </a>
    </div>
    <div class="card-body p-0">
        <?php $renderApprovalTable($recentApprovalDecisions, 'recent-decisions', true); ?>
    </div>
</section>