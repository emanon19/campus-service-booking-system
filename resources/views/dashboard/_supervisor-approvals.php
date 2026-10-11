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

$renderApprovalTable = static function (
    array $items,
    string $tableName,
    bool $showDecision
) use ($e, $formatDate, $formatTime, $statusClass): void {
    echo '<div data-dashboard-approval-table="' . $e($tableName) . '">';

    if ($items === []) {
        echo '<div class="text-center text-body-secondary py-4"'
            . ' data-dashboard-empty>'
            . ($showDecision
                ? 'No recent approval decisions.'
                : 'No pending bookings require your approval.')
            . '</div></div>';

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
        if (!is_array($item)) {
            continue;
        }

        $status = (string) (
            $item['approval_status'] ?? 'unknown'
        );

        $start = $formatTime($item['start_time'] ?? null);
        $end = $formatTime($item['end_time'] ?? null);

        $time = $start !== '' && $end !== ''
            ? $start . ' – ' . $end
            : ($start !== '' ? $start : ($end !== '' ? $end : '—'));

        echo '<tr data-approval-id="'
            . $e($item['approval_id'] ?? '')
            . '">';

        echo '<td>' . $e($item['requester_name'] ?? 'Unknown user')
            . '</td>';
        echo '<td>' . $e($item['resource_name'] ?? 'Unknown resource')
            . '</td>';
        echo '<td>' . $e($formatDate($item['slot_date'] ?? null))
            . '</td>';
        echo '<td>' . $e($time) . '</td>';
        echo '<td><span class="badge '
            . $e($statusClass($status))
            . '">'
            . $e(ucfirst($status))
            . '</span></td>';
        echo '<td>' . $e($item['purpose'] ?? '—') . '</td>';

        if ($showDecision) {
            $decisionDate = $item['decided_at']
                ?? $item['approval_updated_at']
                ?? null;

            echo '<td>' . $e(
                is_string($decisionDate) && $decisionDate !== ''
                    ? $formatDate(substr($decisionDate, 0, 10))
                    : '—'
            ) . '</td>';

            echo '<td>' . $e($item['approval_comment'] ?? '—') . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table></div></div>';
};
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 mb-0">Pending approvals</h2>
        <a
            class="btn btn-sm btn-primary"
            href="<?= $e($baseUrl . '/approvals') ?>"
        >Manage approvals</a>
    </div>
    <div class="card-body p-0">
        <?php
        $renderApprovalTable(
            $pendingApprovalItems,
            'pending',
            false
        );
        ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-body d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Recent approval decisions</h2>
        <a
            class="btn btn-sm btn-outline-primary"
            href="<?= $e($baseUrl . '/approvals') ?>"
        >View all approvals</a>
    </div>
    <div class="card-body p-0">
        <?php
        $renderApprovalTable(
            $recentApprovalDecisions,
            'recent-decisions',
            true
        );
        ?>
    </div>
</div>