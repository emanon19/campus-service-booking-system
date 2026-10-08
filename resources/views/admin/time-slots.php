<?php

declare(strict_types=1);

$title = $title ?? 'Time Slots';
$baseUrl = $baseUrl ?? '';
$apiUrl = $apiUrl ?? ($baseUrl . '/api/time-slots');
$pageUrl = $pageUrl ?? ($baseUrl . '/admin/time-slots');
$csrfToken = $csrfToken ?? null;
?>

<section
    id="timeSlotsPage"
    class="time-slots-page"
    data-api-url="<?= htmlspecialchars($apiUrl, ENT_QUOTES, 'UTF-8') ?>"
    data-page-url="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Time Slots</h1>
            <p class="text-muted mb-0">
                Manage booking time slots and their availability.
            </p>
        </div>

        <button
            type="button"
            id="time-slot-add-button"
            class="btn btn-primary"
        >
            Add Time Slot
        </button>
    </div>

    <div
        id="time-slot-list-alert"
        class="mb-3"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Filters</h2>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-3">
                    <label
                        for="time-slot-date-filter"
                        class="form-label"
                    >
                        Date
                    </label>

                    <input
                        type="date"
                        id="time-slot-date-filter"
                        class="form-control"
                    >
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label
                        for="time-slot-date-from-filter"
                        class="form-label"
                    >
                        From
                    </label>

                    <input
                        type="date"
                        id="time-slot-date-from-filter"
                        class="form-control"
                    >
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label
                        for="time-slot-date-to-filter"
                        class="form-label"
                    >
                        To
                    </label>

                    <input
                        type="date"
                        id="time-slot-date-to-filter"
                        class="form-control"
                    >
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label
                        for="time-slot-peak-filter"
                        class="form-label"
                    >
                        Peak
                    </label>

                    <select
                        id="time-slot-peak-filter"
                        class="form-select"
                    >
                        <option value="">All</option>
                        <option value="true">Peak</option>
                        <option value="false">Off-peak</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label
                        for="time-slot-active-filter"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        id="time-slot-active-filter"
                        class="form-select"
                    >
                        <option value="">All</option>
                        <option value="true">Active</option>
                        <option value="false">Inactive</option>
                    </select>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button
                        type="button"
                        id="time-slot-filter-button"
                        class="btn btn-primary"
                    >
                        Filter
                    </button>

                    <button
                        type="button"
                        id="time-slot-reset-button"
                        class="btn btn-outline-secondary"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Time Slot List</h2>
        </div>

        <div class="table-responsive">
            <table
                id="time-slot-table"
                class="table table-hover align-middle mb-0"
            >
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Start</th>
                        <th scope="col">End</th>
                        <th scope="col">Peak</th>
                        <th scope="col">Status</th>
                        <th
                            scope="col"
                            class="text-end"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody id="time-slot-table-body">
                    <tr>
                        <td
                            colspan="6"
                            class="text-center text-muted py-4"
                        >
                            Loading...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white">
            <nav
                aria-label="Time slot pagination"
            >
                <ul
                    id="time-slot-pagination"
                    class="pagination justify-content-center mb-0"
                ></ul>
            </nav>
        </div>
    </div>
</section>

<div
    class="modal fade"
    id="timeSlotModal"
    tabindex="-1"
    aria-labelledby="timeSlotModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="time-slot-form">
                <div class="modal-header">
                    <h2
                        class="modal-title fs-5"
                        id="timeSlotModalLabel"
                    >
                        Add Time Slot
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
                        id="time-slot-form-alert"
                        class="mb-3"
                        role="alert"
                        aria-live="polite"
                    ></div>

                    <input
                        type="hidden"
                        id="time-slot-id"
                        name="id"
                        value=""
                    >

                    <div class="mb-3">
                        <label
                            for="time-slot-slot-date"
                            class="form-label"
                        >
                            Date
                        </label>

                        <input
                            type="date"
                            id="time-slot-slot-date"
                            name="slot_date"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label
                                for="time-slot-start-time"
                                class="form-label"
                            >
                                Start Time
                            </label>

                            <input
                                type="time"
                                id="time-slot-start-time"
                                name="start_time"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label
                                for="time-slot-end-time"
                                class="form-label"
                            >
                                End Time
                            </label>

                            <input
                                type="time"
                                id="time-slot-end-time"
                                name="end_time"
                                class="form-control"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-check mt-3">
                        <input
                            type="checkbox"
                            id="time-slot-is-peak"
                            name="is_peak"
                            class="form-check-input"
                            value="1"
                        >

                        <label
                            for="time-slot-is-peak"
                            class="form-check-label"
                        >
                            Peak Hour
                        </label>
                    </div>

                    <div class="form-check mt-3">
                        <input
                            type="checkbox"
                            id="time-slot-is-active"
                            name="is_active"
                            class="form-check-input"
                            value="1"
                            checked
                        >

                        <label
                            for="time-slot-is-active"
                            class="form-check-label"
                        >
                            Active
                        </label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        id="time-slot-save-button"
                        class="btn btn-primary"
                    >
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>