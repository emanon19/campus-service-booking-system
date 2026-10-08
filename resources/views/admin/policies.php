<?php

declare(strict_types=1);

$title = $title ?? 'Policies';
$baseUrl = $baseUrl ?? '';
$apiUrl = $apiUrl ?? ($baseUrl . '/api/policies');
$pageUrl = $pageUrl ?? ($baseUrl . '/admin/policies');
?>

<section
    id="policiesPage"
    class="policies-page"
    data-api-url="<?= htmlspecialchars(
        $apiUrl,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-page-url="<?= htmlspecialchars(
        $pageUrl,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Policies</h1>
            <p class="text-muted mb-0">
                Manage system policies and booking configuration.
            </p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="policyCreateButton"
            data-bs-toggle="modal"
            data-bs-target="#policyModal"
        >
            Add Policy
        </button>
    </div>

    <div
        id="policyAlert"
        role="alert"
        aria-live="polite"
    ></div>

    <section class="app-surface">
        <div class="mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label
                        for="policySearch"
                        class="form-label"
                    >
                        Search
                    </label>

                    <input
                        type="search"
                        class="form-control"
                        id="policySearch"
                        placeholder="Search policy key, value, or description..."
                        autocomplete="off"
                    >
                </div>

                <div class="col-12 col-md-3">
                    <label
                        for="policyStatus"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        class="form-select"
                        id="policyStatus"
                    >
                        <option value="">All</option>
                        <option value="true">Active</option>
                        <option value="false">Inactive</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label
                        for="policyPerPage"
                        class="form-label"
                    >
                        Per page
                    </label>

                    <select
                        class="form-select"
                        id="policyPerPage"
                    >
                        <option value="10">10</option>
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <button
                        type="button"
                        class="btn btn-outline-secondary w-100"
                        id="policyResetFilters"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <div
            id="policyLoading"
            class="d-none"
            aria-live="polite"
        >
            Loading policies...
        </div>

        <div
            id="policyTableContainer"
            class="table-responsive"
        >
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Key</th>
                        <th scope="col">Value</th>
                        <th scope="col">Description</th>
                        <th scope="col">Status</th>
                        <th
                            scope="col"
                            class="text-end"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody id="policyTableBody"></tbody>
            </table>
        </div>

        <div
            id="policyEmpty"
            class="d-none"
        >
            <div class="app-empty-state">
                <h2 class="h6 mb-1">No policies found</h2>
                <p class="text-muted mb-0">
                    Try changing the filters or create a new policy.
                </p>
            </div>
        </div>

        <div
            id="policyPagination"
            class="mt-3"
        ></div>
    </section>
</section>

<div
    class="modal fade"
    id="policyModal"
    tabindex="-1"
    aria-labelledby="policyModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form
                id="policyForm"
                novalidate
            >
                <div class="modal-header">
                    <h2
                        class="modal-title fs-5"
                        id="policyModalLabel"
                    >
                        Add Policy
                    </h2>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>
                </div>

                <div class="modal-body">
                    <div
                        id="policyFormAlert"
                        role="alert"
                        aria-live="polite"
                    ></div>

                    <input
                        type="hidden"
                        id="policyId"
                        name="id"
                    >

                    <div class="mb-3">
                        <label
                            for="policyKey"
                            class="form-label"
                        >
                            Policy Key
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="policyKey"
                            name="policy_key"
                            maxlength="100"
                            required
                        >

                        <div
                            class="invalid-feedback"
                            data-field-error="policy_key"
                        ></div>
                    </div>

                    <div class="mb-3">
                        <label
                            for="policyValue"
                            class="form-label"
                        >
                            Policy Value
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="policyValue"
                            name="policy_value"
                            maxlength="255"
                            required
                        >

                        <div
                            class="invalid-feedback"
                            data-field-error="policy_value"
                        ></div>
                    </div>

                    <div class="mb-3">
                        <label
                            for="policyDescription"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            class="form-control"
                            id="policyDescription"
                            name="description"
                            rows="4"
                        ></textarea>

                        <div
                            class="invalid-feedback"
                            data-field-error="description"
                        ></div>
                    </div>

                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="policyIsActive"
                            name="is_active"
                            checked
                        >

                        <label
                            class="form-check-label"
                            for="policyIsActive"
                        >
                            Active
                        </label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        id="policySubmitButton"
                    >
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>