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
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 mb-0">System-wide pending approvals</h2>
        <a
            class="btn btn-sm btn-outline-primary"
            href="<?= $e($baseUrl . '/approvals') ?>"
        >View approvals</a>
    </div>

    <div class="card-body p-0">
        <div data-dashboard-approval-table="admin-pending">
            <?php if ($pendingApprovalItems === []): ?>
                <div
                    class="text-center text-body-secondary py-4"
                    data-dashboard-empty
                >No pending bookings require approval.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Requester</th>
                                <th scope="col">Resource</th>
                                <th scope="col">Date</th>
                                <th scope="col">Time</th>
                                <th scope="col">Status</th>
                                <th scope="col">Purpose</th>
                            </tr>
                        </thead>
                        <tbody data-dashboard-approval-rows>
                            <?php foreach ($pendingApprovalItems as $item): ?>
                                <?php if (!is_array($item)) {
                                    continue;
                                } ?>
                                <?php
                                $start = $formatTime($item['start_time'] ?? null);
                                $end = $formatTime($item['end_time'] ?? null);
                                $time = $start !== '' && $end !== ''
                                    ? $start . ' – ' . $end
                                    : ($start !== '' ? $start : ($end !== '' ? $end : '—'));

                                $status = (string) ($item['approval_status'] ?? 'unknown');
                                ?>
                                <tr data-approval-id="<?= $e($item['approval_id'] ?? '') ?>">
                                    <td><?= $e($item['requester_name'] ?? 'Unknown user') ?></td>
                                    <td><?= $e($item['resource_name'] ?? 'Unknown resource') ?></td>
                                    <td><?= $e($formatDate($item['slot_date'] ?? null)) ?></td>
                                    <td><?= $e($time) ?></td>
                                    <td>
                                        <span class="badge <?= $e($statusClass($status)) ?>">
                                            <?= $e(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td><?= $e($item['purpose'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>