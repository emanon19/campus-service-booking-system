<?php

declare(strict_types=1);

/**
 * Location management page.
 *
 * Expected variables:
 * - $title
 * - $baseUrl
 */
?>

<div
    id="locationsPage"
    class="locations-page"
    data-api-url="<?= htmlspecialchars(
        $baseUrl . '/api/locations',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Locations</h1>
            <p class="text-muted mb-0">
                Manage campus locations used by bookable resources.
            </p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="locationCreateButton"
            data-bs-toggle="modal"
            data-bs-target="#locationModal"
        >
            Add Location
        </button>
    </div>

    <div id="locationAlert"></div>

    <section class="app-surface">
        <div class="locations-toolbar mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label
                        for="locationSearch"
                        class="form-label"
                    >
                        Search
                    </label>

                    <input
                        type="search"
                        class="form-control"
                        id="locationSearch"
                        placeholder="Search locations..."
                        autocomplete="off"
                    >
                </div>

                <div class="col-12 col-md-3">
                    <label
                        for="locationBuildingFilter"
                        class="form-label"
                    >
                        Building
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="locationBuildingFilter"
                        placeholder="Building"
                        maxlength="150"
                    >
                </div>

                <div class="col-12 col-md-2">
                    <label
                        for="locationFloorFilter"
                        class="form-label"
                    >
                        Floor
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="locationFloorFilter"
                        placeholder="Floor"
                        maxlength="50"
                    >
                </div>

                <div class="col-12 col-md-2">
                    <label
                        for="locationStatus"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        class="form-select"
                        id="locationStatus"
                    >
                        <option value="">All</option>
                        <option value="true">Active</option>
                        <option value="false">Inactive</option>
                    </select>
                </div>

                <div class="col-12 col-md-1">
                    <button
                        type="button"
                        class="btn btn-outline-secondary w-100"
                        id="locationResetFilters"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <div
            id="locationLoading"
            class="locations-loading d-none"
            aria-live="polite"
        >
            Loading locations...
        </div>

        <div
            id="locationTableContainer"
            class="table-responsive"
        >
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Building</th>
                        <th scope="col">Floor</th>
                        <th scope="col">Room</th>
                        <th scope="col">Status</th>
                        <th
                            scope="col"
                            class="text-end"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody id="locationTableBody"></tbody>
            </table>
        </div>

        <div
            id="locationEmpty"
            class="d-none"
        >
            <div class="app-empty-state">
                <h2 class="h6 mb-1">No locations found</h2>
                <p class="text-muted mb-0">
                    Try changing the filters or create a new location.
                </p>
            </div>
        </div>

        <div
            id="locationPagination"
            class="mt-3"
        ></div>
    </section>
</div>

<div
    class="modal fade"
    id="locationModal"
    tabindex="-1"
    aria-labelledby="locationModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="locationForm" novalidate>
                <div class="modal-header">
                    <h2
                        class="modal-title fs-5"
                        id="locationModalLabel"
                    >
                        Add Location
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
                        id="locationId"
                        name="id"
                    >

                    <div class="mb-3">
                        <label
                            for="locationName"
                            class="form-label"
                        >
                            Name
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="locationName"
                            name="name"
                            maxlength="150"
                            required
                        >

                        <div
                            class="invalid-feedback"
                            data-field-error="name"
                        ></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label
                                for="locationBuilding"
                                class="form-label"
                            >
                                Building
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationBuilding"
                                name="building"
                                maxlength="150"
                            >

                            <div
                                class="invalid-feedback"
                                data-field-error="building"
                            ></div>
                        </div>

                        <div class="col-12 col-md-3">
                            <label
                                for="locationFloor"
                                class="form-label"
                            >
                                Floor
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationFloor"
                                name="floor"
                                maxlength="50"
                            >

                            <div
                                class="invalid-feedback"
                                data-field-error="floor"
                            ></div>
                        </div>

                        <div class="col-12 col-md-3">
                            <label
                                for="locationRoomNumber"
                                class="form-label"
                            >
                                Room
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationRoomNumber"
                                name="room_number"
                                maxlength="50"
                            >

                            <div
                                class="invalid-feedback"
                                data-field-error="room_number"
                            ></div>
                        </div>
                    </div>

                    <div class="mt-3 mb-3">
                        <label
                            for="locationDescription"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            class="form-control"
                            id="locationDescription"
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
                            id="locationIsActive"
                            name="is_active"
                            checked
                        >

                        <label
                            class="form-check-label"
                            for="locationIsActive"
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
                        id="locationSubmitButton"
                    >
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>