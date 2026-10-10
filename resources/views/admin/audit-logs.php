<?php

declare(strict_types=1);

?>
<div
    id="auditLogsPage"
    class="container-fluid py-4"
    data-api-url="<?= htmlspecialchars((string) ($apiUrl ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
    data-page-url="<?= htmlspecialchars((string) ($pageUrl ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Audit Logs</h1>
            <p class="text-muted mb-0">
                Review recorded application actions and filter them by actor, action, entity, and date.
            </p>
        </div>
        <button id="auditRefreshButton" type="button" class="btn btn-outline-secondary">
            Refresh
        </button>
    </div>

    <div
        id="auditAlert"
        class="alert d-none"
        role="alert"
        aria-live="polite"
    ></div>

    <section class="card mb-4" aria-labelledby="auditFiltersHeading">
        <div class="card-header">
            <h2 id="auditFiltersHeading" class="h6 mb-0">Filters</h2>
        </div>

        <div class="card-body">
            <form id="auditFiltersForm">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditActorId" class="form-label">Actor user ID</label>
                        <input
                            id="auditActorId"
                            name="user_id"
                            type="number"
                            class="form-control"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            placeholder="Any actor"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditAction" class="form-label">Action</label>
                        <input
                            id="auditAction"
                            name="action"
                            type="text"
                            class="form-control"
                            maxlength="100"
                            placeholder="e.g. booking.created"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditEntityType" class="form-label">Entity type</label>
                        <input
                            id="auditEntityType"
                            name="entity_type"
                            type="text"
                            class="form-control"
                            maxlength="100"
                            placeholder="e.g. booking"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditEntityId" class="form-label">Entity ID</label>
                        <input
                            id="auditEntityId"
                            name="entity_id"
                            type="number"
                            class="form-control"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            placeholder="Any entity"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditDateFrom" class="form-label">From date</label>
                        <input id="auditDateFrom" name="from" type="date" class="form-control">
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditDateTo" class="form-label">To date</label>
                        <input id="auditDateTo" name="to" type="date" class="form-control">
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="auditPerPage" class="form-label">Rows per page</label>
                        <select id="auditPerPage" name="per_page" class="form-select">
                            <option value="10">10</option>
                            <option value="20" selected>20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button id="auditApplyFilters" type="submit" class="btn btn-primary">
                            Apply filters
                        </button>
                        <button id="auditClearFilters" type="button" class="btn btn-outline-secondary">
                            Clear filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="card" aria-labelledby="auditResultsHeading">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 id="auditResultsHeading" class="h6 mb-0">Recorded activity</h2>
            <span id="auditResultCount" class="small text-muted" aria-live="polite">
                Ready to load
            </span>
        </div>

        <div id="auditLoading" class="p-4 text-center d-none" role="status" aria-live="polite">
            <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
            Loading audit logs…
        </div>

        <div id="auditEmpty" class="p-4 text-center text-muted d-none">
            No audit logs match the selected filters.
        </div>

        <div id="auditTableContainer" class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date and time</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Action</th>
                        <th scope="col">Entity</th>
                        <th scope="col">Entity ID</th>
                        <th scope="col">IP address</th>
                        <th scope="col">Details</th>
                    </tr>
                </thead>
                <tbody id="auditTableBody"></tbody>
            </table>
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-3">
            <span id="auditPaginationSummary" class="small text-muted">
                Page 1
            </span>
            <nav aria-label="Audit log pagination">
                <ul id="auditPagination" class="pagination pagination-sm mb-0"></ul>
            </nav>
        </div>
    </section>
</div>

<div class="modal fade" id="auditDetailsModal" tabindex="-1" aria-labelledby="auditDetailsTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="auditDetailsTitle" class="modal-title fs-5">Audit entry details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <pre id="auditDetailsContent" class="small text-wrap mb-0"></pre>
            </div>
        </div>
    </div>
</div>