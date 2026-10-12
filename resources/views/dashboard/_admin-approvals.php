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

$pendingApprovalItems = array_values(array_filter(
    $pendingApprovalItems,
    'is_array'
));
?>

<section class="card dashboard-section mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="dashboard-section-title">System-wide pending approvals</h2>
            <p class="small text-body-secondary mb-0 mt-1">
                Requests waiting for an approval decision.
            </p>
        </div>
        <a class="btn btn-sm btn-primary" href="<?= $e($baseUrl . '/approvals') ?>">
            View approvals
            <?php if ($pendingApprovalItems !== []): ?>
                <span class="badge text-bg-light ms-1"><?= $e(count($pendingApprovalItems)) ?></span>
            <?php endif; ?>
        </a>
    </div>

    <div class="card-body p-0">
        <div data-dashboard-approval-table="admin-pending">
            <?php if ($pendingApprovalItems === []): ?>
                <div class="dashboard-empty" data-dashboard-empty>
                    <span class="dashboard-empty-icon" aria-hidden="true">✓</span>
                    <p class="mb-1 fw-semibold">You're all caught up</p>
                    <p class="mb-0 text-body-secondary small">
                        No pending bookings require approval.
                    </p>
                </div>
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
                                <?php
                                $start = $formatTime($item['start_time'] ?? null);
                                $end = $formatTime($item['end_time'] ?? null);

                                if ($start !== '' && $end !== '') {
                                    $time = $start . ' – ' . $end;
                                } else {
                                    $time = $start !== '' ? $start : $end;
                                }

                                $status = (string) ($item['approval_status'] ?? 'unknown');
                                ?>
                                <tr data-approval-id="<?= $e($item['approval_id'] ?? '') ?>">
                                    <td><?= $e($item['requester_name'] ?? 'Unknown user') ?></td>
                                    <td>
                                        <span class="fw-semibold">
                                            <?= $e($item['resource_name'] ?? 'Unknown resource') ?>
                                        </span>
                                    </td>
                                    <td class="text-nowrap"><?= $e($formatDate($item['slot_date'] ?? null)) ?></td>
                                    <td class="text-nowrap"><?= $e($time !== '' ? $time : '—') ?></td>
                                    <td>
                                        <span class="badge <?= $e($statusClass($status)) ?>">
                                            <?= $e(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td class="dashboard-purpose"><?= $e($item['purpose'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>