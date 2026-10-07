<?php

declare(strict_types=1);

/**
 * Resource Type management page.
 *
 * Expected variables:
 * - $title
 * - $baseUrl
 */
?>

<div
    id="resourceTypesPage"
    class="resource-types-page"
    data-api-url="<?= htmlspecialchars(
        $baseUrl . '/api/resource-types',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Resource Types</h1>
            <p class="text-muted mb-0">
                Manage the types of campus resources available for booking.
            </p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="resourceTypeCreateButton"
            data-bs-toggle="modal"
            data-bs-target="#resourceTypeModal"
        >
            Add Resource Type
        </button>
    </div>

    <div id="resourceTypeAlert"></div>

    <section class="app-surface">
        <div class="resource-types-toolbar mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label
                        for="resourceTypeSearch"
                        class="form-label"
                    >
                        Search
                    </label>

                    <input
                        type="search"
                        class="form-control"
                        id="resourceTypeSearch"
                        placeholder="Search resource types..."
                        autocomplete="off"
                    >
                </div>

                <div class="col-12 col-md-3">
                    <label
                        for="resourceTypeStatus"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        class="form-select"
                        id="resourceTypeStatus"
                    >
                        <option value="">All</option>
                        <option value="true">Active</option>
                        <option value="false">Inactive</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label
                        for="resourceTypeApproval"
                        class="form-label"
                    >
                        Approval
                    </label>

                    <select
                        class="form-select"
                        id="resourceTypeApproval"
                    >
                        <option value="">All</option>
                        <option value="true">Required</option>
                        <option value="false">Not required</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <button
                        type="button"
                        class="btn btn-outline-secondary w-100"
                        id="resourceTypeResetFilters"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <div
            id="resourceTypeLoading"
            class="resource-types-loading d-none"
            aria-live="polite"
        >
            Loading resource types...
        </div>

        <div
            id="resourceTypeTableContainer"
            class="table-responsive"
        >
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Description</th>
                        <th scope="col">Approval</th>
                        <th scope="col">Status</th>
                        <th
                            scope="col"
                            class="text-end"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody id="resourceTypeTableBody"></tbody>
            </table>
        </div>

        <div
            id="resourceTypeEmpty"
            class="d-none"
        >
            <div class="app-empty-state">
                <h2 class="h6 mb-1">No resource types found</h2>
                <p class="text-muted mb-0">
                    Try changing the filters or create a new resource type.
                </p>
            </div>
        </div>

        <div
            id="resourceTypePagination"
            class="mt-3"
        ></div>
    </section>
</div>

<div
    class="modal fade"
    id="resourceTypeModal"
    tabindex="-1"
    aria-labelledby="resourceTypeModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="resourceTypeForm" novalidate>
                <div class="modal-header">
                    <h2
                        class="modal-title fs-5"
                        id="resourceTypeModalLabel"
                    >
                        Add Resource Type
                    </h2>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>
                </div>

                <div class="modal-body">
                    <input
                        type="hidden"
                        id="resourceTypeId"
                        name="id"
                    >

                    <div class="mb-3">
                        <label
                            for="resourceTypeName"
                            class="form-label"
                        >
                            Name
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="resourceTypeName"
                            name="name"
                            maxlength="100"
                            required
                        >

                        <div
                            class="invalid-feedback"
                            data-field-error="name"
                        ></div>
                    </div>

                    <div class="mb-3">
                        <label
                            for="resourceTypeDescription"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            class="form-control"
                            id="resourceTypeDescription"
                            name="description"
                            rows="4"
                        ></textarea>

                        <div
                            class="invalid-feedback"
                            data-field-error="description"
                        ></div>
                    </div>

                    <div class="form-check mb-3">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="resourceTypeRequiresApproval"
                            name="requires_approval"
                        >

                        <label
                            class="form-check-label"
                            for="resourceTypeRequiresApproval"
                        >
                            Requires supervisor approval
                        </label>
                    </div>

                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="resourceTypeIsActive"
                            name="is_active"
                            checked
                        >

                        <label
                            class="form-check-label"
                            for="resourceTypeIsActive"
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
                        id="resourceTypeSubmitButton"
                    >
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>