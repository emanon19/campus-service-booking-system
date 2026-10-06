<?php

declare(strict_types=1);

/**
 * @var string $title
 * @var string $baseUrl
 */
?>

<section
    class="resource-types-page py-4 py-lg-5"
    data-resource-types-page
>
    <div class="container-fluid app-content px-3 px-lg-4">

        <div class="resource-types-header mb-4">
            <div>
                <h1 class="mb-2">
                    Resource Types
                </h1>

                <p class="text-muted mb-0">
                    Manage the categories of campus resources.
                </p>
            </div>

            <div class="resource-types-header-actions">
                <button
                    type="button"
                    class="btn btn-primary"
                    data-resource-type-create
                >
                    Add Resource Type
                </button>
            </div>
        </div>

        <div
            class="alert-container mb-3"
            data-app-alert-container
        ></div>

        <section class="app-surface resource-types-panel">

            <div class="resource-types-toolbar">
                <div class="resource-types-search">
                    <label
                        for="resourceTypeSearch"
                        class="form-label"
                    >
                        Search
                    </label>

                    <input
                        type="search"
                        id="resourceTypeSearch"
                        class="form-control"
                        placeholder="Search resource types..."
                        data-resource-type-search
                    >
                </div>

                <div class="resource-types-filter">
                    <label
                        for="resourceTypeStatus"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        id="resourceTypeStatus"
                        class="form-select"
                        data-resource-type-status
                    >
                        <option value="">
                            All
                        </option>

                        <option value="true">
                            Active
                        </option>

                        <option value="false">
                            Inactive
                        </option>
                    </select>
                </div>

                <div class="resource-types-filter">
                    <label
                        for="resourceTypeApproval"
                        class="form-label"
                    >
                        Approval
                    </label>

                    <select
                        id="resourceTypeApproval"
                        class="form-select"
                        data-resource-type-approval
                    >
                        <option value="">
                            All
                        </option>

                        <option value="true">
                            Required
                        </option>

                        <option value="false">
                            Not required
                        </option>
                    </select>
                </div>
            </div>

            <div
                class="resource-types-table-wrapper app-table-wrapper"
            >
                <table
                    class="table table-hover app-table resource-types-table"
                    data-resource-types-table
                >
                    <thead>
                        <tr>
                            <th scope="col">#</th>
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

                    <tbody>
                        <tr>
                            <td
                                colspan="6"
                                class="text-center text-muted py-4"
                            >
                                Resource types will appear here.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="resource-types-pagination"
                data-resource-type-pagination
            ></div>
        </section>
    </div>
</section>

<div
    class="modal fade"
    id="resourceTypeModal"
    tabindex="-1"
    aria-labelledby="resourceTypeModalLabel"
    aria-hidden="true"
    data-app-modal
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content app-modal-content">

            <div class="modal-header app-modal-header">
                <h2
                    class="modal-title fs-5"
                    id="resourceTypeModalLabel"
                    data-resource-type-modal-title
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

            <form
                id="resourceTypeForm"
                data-app-modal-form
                data-resource-type-form
            >
                <div class="modal-body">

                    <div
                        class="alert-container mb-3"
                        data-app-alert-container
                    ></div>

                    <input
                        type="hidden"
                        name="id"
                        data-resource-type-id
                    >

                    <div class="app-form-group">
                        <label
                            for="resourceTypeName"
                            class="form-label"
                        >
                            Name
                        </label>

                        <input
                            type="text"
                            id="resourceTypeName"
                            name="name"
                            class="form-control"
                            maxlength="100"
                            required
                            autocomplete="off"
                            data-resource-type-name
                        >
                    </div>

                    <div class="app-form-group">
                        <label
                            for="resourceTypeDescription"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            id="resourceTypeDescription"
                            name="description"
                            class="form-control"
                            rows="4"
                            data-resource-type-description
                        ></textarea>
                    </div>

                    <div class="app-form-group">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                id="resourceTypeRequiresApproval"
                                name="requires_approval"
                                class="form-check-input"
                                value="1"
                                data-resource-type-approval-input
                            >

                            <label
                                for="resourceTypeRequiresApproval"
                                class="form-check-label"
                            >
                                Requires supervisor approval
                            </label>
                        </div>
                    </div>

                    <div class="app-form-group mb-0">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                id="resourceTypeIsActive"
                                name="is_active"
                                class="form-check-input"
                                value="1"
                                checked
                                data-resource-type-active-input
                            >

                            <label
                                for="resourceTypeIsActive"
                                class="form-check-label"
                            >
                                Active
                            </label>
                        </div>
                    </div>
                </div>

                <div class="modal-footer app-modal-footer">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        data-resource-type-submit
                    >
                        Save Resource Type
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>