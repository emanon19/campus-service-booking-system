<form
    id="bookingForm"
    data-booking-form
    data-base-url="<?= htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-availability-url="<?= htmlspecialchars(
        rtrim((string) ($baseUrl ?? ''), '/') . '/api/availability',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div class="mb-3">
        <label for="resource_id" class="form-label">Resource</label>
        <select
            id="resource_id"
            name="resource_id"
            class="form-select"
            required
        >
            <option value="">Select a resource</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="booking_date" class="form-label">Date</label>
        <input
            id="booking_date"
            name="date"
            type="date"
            class="form-control"
            min="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label for="time_slot_id" class="form-label">Available time slot</label>
        <select
            id="time_slot_id"
            name="time_slot_id"
            class="form-select"
            required
            disabled
        >
            <option value="">Select an available time slot</option>
        </select>
    </div>

    <div
        id="availabilityFeedback"
        class="availability-feedback alert alert-info"
        role="status"
        aria-live="polite"
        hidden
    ></div>

    <button
        id="refreshAvailability"
        type="button"
        class="btn btn-outline-secondary"
        data-refresh-availability
    >
        Refresh availability
    </button>

    <button type="submit" class="btn btn-primary" disabled>
        Create booking
    </button>
</form>