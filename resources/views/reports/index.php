<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');

$reportTypes = [
    'bookings' => 'Booking Reports',
    'resource_utilization' => 'Resource Utilization',
    'user_activity' => 'User Activity',
    'approvals' => 'Approval Reports',
    'peak_hours' => 'Peak-Hour Reports',
];

$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>

<section
    class="container-fluid py-4"
    data-reports-page
    data-api-url="<?= $escape($baseUrl) ?>"
>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Reports</h1>
            <p class="text-muted mb-0">
                Review bookings, resource utilization, user activity, approvals, and peak-hour usage.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button
                type="button"
                class="btn btn-outline-success"
                data-reports-export-excel
            >
                <span data-reports-export-label>Export Excel</span>
                <span
                    class="spinner-border spinner-border-sm ms-1 d-none"
                    aria-hidden="true"
                    data-reports-export-spinner="excel"
                ></span>
            </button>

            <button
                type="button"
                class="btn btn-outline-danger"
                data-reports-export-pdf
            >
                <span data-reports-export-label>Export PDF</span>
                <span
                    class="spinner-border spinner-border-sm ms-1 d-none"
                    aria-hidden="true"
                    data-reports-export-spinner="pdf"
                ></span>
            </button>

            <button
                type="button"
                class="btn btn-outline-secondary"
                data-reports-reset
            >
                Reset filters
            </button>
        </div>
    </div>

    <div
        class="alert alert-success d-none"
        role="status"
        aria-live="polite"
        data-reports-export-success
        hidden
    ></div>

    <div
        class="alert alert-danger d-none"
        role="alert"
        data-reports-error
        hidden
    ></div>

    <section class="card shadow-sm mb-4" aria-labelledby="reportFiltersHeading">
        <div class="card-header bg-body">
            <h2 class="h6 mb-0" id="reportFiltersHeading">Report filters</h2>
        </div>

        <div class="card-body">
            <form data-reports-filter-form>
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="reportType" class="form-label">
                            Report type
                        </label>
                        <select
                            class="form-select"
                            id="reportType"
                            name="type"
                            required
                            data-reports-type
                        >
                            <?php foreach ($reportTypes as $value => $label): ?>
                                <option
                                    value="<?= $escape($value) ?>"
                                    <?= $value === 'bookings' ? 'selected' : '' ?>
                                >
                                    <?= $escape($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="reportStartDate" class="form-label">
                            Start date
                        </label>
                        <input
                            type="date"
                            class="form-control"
                            id="reportStartDate"
                            name="start_date"
                            data-reports-start-date
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="reportEndDate" class="form-label">
                            End date
                        </label>
                        <input
                            type="date"
                            class="form-control"
                            id="reportEndDate"
                            name="end_date"
                            data-reports-end-date
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="reportStatus" class="form-label">
                            Booking status
                        </label>
                        <select
                            class="form-select"
                            id="reportStatus"
                            name="status"
                            data-reports-status
                        >
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        data-reports-apply
                    >
                        Apply filters
                    </button>

                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-reports-refresh
                    >
                        Refresh report
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="mb-4" aria-labelledby="reportSummaryHeading">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h5 mb-0" id="reportSummaryHeading">Summary</h2>
            <span class="small text-muted" data-reports-summary-caption>
                Apply filters to generate report metrics.
            </span>
        </div>

        <div class="row g-3" data-reports-summary>
            <?php
            $summaryCards = [
                ['key' => 'total', 'label' => 'Total records'],
                ['key' => 'approved', 'label' => 'Approved'],
                ['key' => 'pending', 'label' => 'Pending'],
                ['key' => 'rejected', 'label' => 'Rejected'],
            ];
            ?>

            <?php foreach ($summaryCards as $card): ?>
                <div
                    class="col-12 col-sm-6 col-xl-3"
                    data-reports-summary-card="<?= $escape($card['key']) ?>"
                >
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <p
                                class="text-muted small mb-2"
                                data-reports-metric-label="<?= $escape($card['key']) ?>"
                            >
                                <?= $escape($card['label']) ?>
                            </p>
                            <p
                                class="h3 mb-0"
                                data-reports-metric="<?= $escape($card['key']) ?>"
                            >
                                —
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card shadow-sm" aria-labelledby="reportResultsHeading">
        <div class="card-header bg-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0" id="reportResultsHeading">Report results</h2>
            <span class="small text-muted" data-reports-result-count>
                No results loaded
            </span>
        </div>

        <div
            class="alert alert-info rounded-0 mb-0 d-none"
            role="status"
            data-reports-loading
            hidden
        >
            Loading report…
        </div>

        <div
            class="alert alert-warning rounded-0 mb-0 d-none"
            role="status"
            data-reports-empty
            hidden
        >
            No records match the selected filters.
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" data-reports-table-head>
                    <tr>
                        <th scope="col">Report details</th>
                        <th scope="col">Values</th>
                    </tr>
                </thead>
                <tbody data-reports-table-body>
                    <tr data-reports-placeholder>
                        <td colspan="2" class="text-center text-muted py-4">
                            Choose a report type and apply filters to view results.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small text-muted" data-reports-pagination-info>
                Page 1
            </span>

            <nav aria-label="Report pagination">
                <ul
                    class="pagination pagination-sm mb-0"
                    data-reports-pagination
                >
                    <li class="page-item disabled">
                        <button
                            type="button"
                            class="page-link"
                            data-reports-page-prev
                            disabled
                        >
                            Previous
                        </button>
                    </li>
                    <li class="page-item disabled">
                        <button
                            type="button"
                            class="page-link"
                            data-reports-page-next
                            disabled
                        >
                            Next
                        </button>
                    </li>
                </ul>
            </nav>
        </div>
    </section>
</section>