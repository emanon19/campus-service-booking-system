<?php

declare(strict_types=1);

$baseUrl = rtrim($baseUrl ?? '', '/');
$today = date('Y-m-d');
$apiUrl = static fn (string $path): string =>
    $baseUrl . '/api/' . ltrim($path, '/');
?>

<section
    id="bookingsPage"
    class="bookings-page app-stack"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
    data-api-url="<?= htmlspecialchars($apiUrl('bookings'), ENT_QUOTES, 'UTF-8') ?>"
    data-availability-api-url="<?= htmlspecialchars($apiUrl('availability'), ENT_QUOTES, 'UTF-8') ?>"
    data-my-bookings-api-url="<?= htmlspecialchars($apiUrl('bookings/mine'), ENT_QUOTES, 'UTF-8') ?>"
>
    <div
        id="resourcesPage"
        data-api-url="<?= htmlspecialchars($apiUrl('resources'), ENT_QUOTES, 'UTF-8') ?>"
        hidden
    ></div>

    <div
        id="timeSlotsPage"
        data-api-url="<?= htmlspecialchars($apiUrl('time-slots'), ENT_QUOTES, 'UTF-8') ?>"
        hidden
    ></div>

    <header class="bookings-page-header">
        <div>
            <p class="text-muted small text-uppercase fw-semibold mb-2">
                Campus services
            </p>
            <h1 class="mb-2">My Bookings</h1>
            <p class="text-muted mb-0">
                Book campus resources and manage your reservations.
            </p>
        </div>
    </header>

    <div
        id="bookings-feedback"
        class="alert d-none"
        role="status"
        aria-live="polite"
    ></div>

    <section
        class="app-surface p-3 p-md-4"
        aria-labelledby="create-booking-heading"
    >
        <div class="mb-4">
            <h2 id="create-booking-heading" class="h4 mb-2">
                Create a booking
            </h2>
            <p class="text-muted mb-0">
                Select a resource, date, available time slot, and purpose.
            </p>
        </div>

        <form id="booking-form" novalidate>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="booking-resource" class="form-label">
                        Resource
                    </label>
                    <select
                        id="booking-resource"
                        name="resource_id"
                        class="form-select"
                        required
                        aria-describedby="booking-resource-help"
                    >
                        <option value="">Select a resource</option>
                    </select>
                    <div id="booking-resource-help" class="form-text">
                        Select an active resource.
                    </div>
                    <div class="invalid-feedback">
                        Please select a resource.
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="booking-date" class="form-label">
                        Booking date
                    </label>
                    <input
                        type="date"
                        id="booking-date"
                        name="booking_date"
                        class="form-control"
                        min="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <div class="invalid-feedback">
                        Please select a valid booking date.
                    </div>
                </div>

                <div class="col-12">
                    <label for="booking-purpose" class="form-label">
                        Purpose
                    </label>
                    <textarea
                        id="booking-purpose"
                        name="purpose"
                        class="form-control"
                        rows="3"
                        maxlength="1000"
                        required
                        placeholder="Explain how you intend to use this resource."
                        aria-describedby="booking-purpose-help"
                    ></textarea>
                    <div id="booking-purpose-help" class="form-text">
                        Maximum 1,000 characters.
                    </div>
                    <div class="invalid-feedback">
                        Please enter the purpose of your booking.
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <label class="form-label">Available time slots</label>
                <input
                    type="hidden"
                    id="booking-time-slot-id"
                    name="time_slot_id"
                    value=""
                >
                <div
                    id="booking-time-slots"
                    class="booking-time-slots"
                    aria-label="Available time slots"
                    aria-live="polite"
                >
                    <p class="text-muted mb-0">
                        Loading time slots...
                    </p>
                </div>
                <div
                    id="booking-time-slot-feedback"
                    class="invalid-feedback"
                >
                    Please select an available time slot.
                </div>
            </div>

            <div
                id="booking-availability-feedback"
                class="alert d-none mt-3 mb-0"
                role="status"
                aria-live="polite"
            ></div>

            <div class="app-form-actions mt-4">
                <button
                    type="submit"
                    id="submit-booking"
                    class="btn btn-primary"
                    disabled
                >
                    Create booking
                </button>
            </div>
        </form>
    </section>

    <section
        class="app-surface p-3 p-md-4"
        aria-labelledby="my-bookings-heading"
    >
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h2 id="my-bookings-heading" class="h4 mb-2">
                    Booking history
                </h2>
                <p class="text-muted mb-0">
                    View the status and details of your bookings.
                </p>
            </div>

            <button
                type="button"
                id="refresh-bookings"
                class="btn btn-outline-secondary"
            >
                Refresh
            </button>
        </div>

        <div class="app-table-wrapper">
            <table class="table table-hover app-table">
                <thead>
                    <tr>
                        <th scope="col">Booking ID</th>
                        <th scope="col">Resource</th>
                        <th scope="col">Date</th>
                        <th scope="col">Time</th>
                        <th scope="col">Status</th>
                        <th scope="col">Created</th>
                        <th scope="col">
                            <span class="app-visually-hidden">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody id="my-bookings-body">
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Loading bookings...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="my-bookings-empty" class="app-empty-state d-none">
            <h3 class="app-empty-state-title">No bookings yet</h3>
            <p class="app-empty-state-message">
                Create a booking when you need a campus resource.
            </p>
        </div>
    </section>
</section>

<div
    class="modal fade"
    id="editBookingModal"
    tabindex="-1"
    aria-labelledby="edit-booking-heading"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="edit-booking-form" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="edit-booking-heading">
                        Edit booking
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
                        id="edit-booking-feedback"
                        class="alert d-none"
                        role="status"
                        aria-live="polite"
                    ></div>

                    <input type="hidden" id="edit-booking-id">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label
                                for="edit-booking-resource"
                                class="form-label"
                            >
                                Resource
                            </label>
                            <select
                                id="edit-booking-resource"
                                name="resource_id"
                                class="form-select"
                                required
                            >
                                <option value="">Select a resource</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select a resource.
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label
                                for="edit-booking-date"
                                class="form-label"
                            >
                                Booking date
                            </label>
                            <input
                                type="date"
                                id="edit-booking-date"
                                name="booking_date"
                                class="form-control"
                                min="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <div class="invalid-feedback">
                                Please select a valid booking date.
                            </div>
                        </div>

                        <div class="col-12">
                            <label
                                for="edit-booking-purpose"
                                class="form-label"
                            >
                                Purpose
                            </label>
                            <textarea
                                id="edit-booking-purpose"
                                name="purpose"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                required
                            ></textarea>
                            <div class="invalid-feedback">
                                Enter a purpose of up to 1,000 characters.
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="form-label">Available time slots</label>
                        <input
                            type="hidden"
                            id="edit-booking-time-slot-id"
                            name="time_slot_id"
                        >
                        <div
                            id="edit-booking-time-slots"
                            class="booking-time-slots"
                            aria-label="Available time slots"
                            aria-live="polite"
                        ></div>
                        <div
                            id="edit-booking-time-slot-feedback"
                            class="invalid-feedback"
                        >
                            Please select an available time slot.
                        </div>
                    </div>

                    <div
                        id="edit-booking-availability-feedback"
                        class="alert d-none mt-3 mb-0"
                        role="status"
                        aria-live="polite"
                    ></div>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal"
                    >
                        Close
                    </button>
                    <button
                        type="submit"
                        id="submit-edit-booking"
                        class="btn btn-primary"
                        disabled
                    >
                        Save changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>