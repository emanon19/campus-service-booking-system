<?php

declare(strict_types=1);
?>

<div
    class="container-fluid py-4"
    id="resourceFormPage"
    data-api-url="<?= htmlspecialchars(
        $baseUrl . '/api/resources',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-page-url="<?= htmlspecialchars(
        $baseUrl . '/resources',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Create Resource</h1>
            <p class="text-muted mb-0">
                Add a campus resource available for booking.
            </p>
        </div>

        <a
            href="<?= htmlspecialchars(
                $baseUrl . '/resources',
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            class="btn btn-outline-secondary"
        >
            Back to Resources
        </a>
    </div>

    <div
        id="resource-form-alert"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h2 class="h5 mb-0">Resource Information</h2>
        </div>

        <div class="card-body">
            <form
                id="resource-form"
                novalidate
            >
                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label
                            for="resource-type"
                            class="form-label"
                        >
                            Resource Type
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            id="resource-type"
                            name="resource_type_id"
                            class="form-select"
                            required
                        >
                            <option value="">
                                Loading resource types...
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label
                            for="resource-location"
                            class="form-label"
                        >
                            Location
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            id="resource-location"
                            name="location_id"
                            class="form-select"
                            required
                        >
                            <option value="">
                                Loading locations...
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label
                            for="resource-name"
                            class="form-label"
                        >
                            Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            id="resource-name"
                            name="name"
                            class="form-control"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label
                            for="resource-code"
                            class="form-label"
                        >
                            Code
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            id="resource-code"
                            name="code"
                            class="form-control"
                            maxlength="50"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label
                            for="resource-description"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            id="resource-description"
                            name="description"
                            class="form-control"
                            rows="4"
                        ></textarea>
                    </div>

                    <div class="col-12 col-md-4">
                        <label
                            for="resource-capacity"
                            class="form-label"
                        >
                            Capacity
                        </label>

                        <input
                            type="number"
                            id="resource-capacity"
                            name="capacity"
                            class="form-control"
                            min="1"
                        >
                    </div>

                    <div class="col-12 col-md-4">
                        <label
                            for="resource-status"
                            class="form-label"
                        >
                            Status
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            id="resource-status"
                            name="status"
                            class="form-select"
                            required
                        >
                            <option value="available">
                                Available
                            </option>

                            <option value="maintenance">
                                Maintenance
                            </option>

                            <option value="inactive">
                                Inactive
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label
                            for="resource-active"
                            class="form-label"
                        >
                            Active
                        </label>

                        <select
                            id="resource-active"
                            name="is_active"
                            class="form-select"
                        >
                            <option value="true" selected>
                                Active
                            </option>

                            <option value="false">
                                Inactive
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a
                        href="<?= htmlspecialchars(
                            $baseUrl . '/resources',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        class="btn btn-outline-secondary"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Create Resource
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>