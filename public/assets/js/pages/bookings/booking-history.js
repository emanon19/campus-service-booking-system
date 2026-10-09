'use strict';

/**
 * Booking history, edit modal, and AJAX updates.
 */
(function (window, document) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Bookings = window.App.Pages.Bookings || {};

    const state = {
        bookings: [],
        resources: [],
        timeSlots: [],
        editingBooking: null,
        loading: false,
        submitting: false,
        cancellingIds: new Set(),
        requestId: 0,
        slotRequestId: 0
    };

    const elements = {};

    function cacheElements() {
        elements.page = document.getElementById('bookingsPage');
        elements.tableBody = document.getElementById('my-bookings-body');
        elements.empty = document.getElementById('my-bookings-empty');
        elements.refresh = document.getElementById('refresh-bookings');
        elements.feedback = document.getElementById('bookings-feedback');
        elements.modal = document.getElementById('editBookingModal');
        elements.form = document.getElementById('edit-booking-form');
        elements.id = document.getElementById('edit-booking-id');
        elements.resource = document.getElementById('edit-booking-resource');
        elements.date = document.getElementById('edit-booking-date');
        elements.purpose = document.getElementById('edit-booking-purpose');
        elements.timeSlotId = document.getElementById('edit-booking-time-slot-id');
        elements.timeSlots = document.getElementById('edit-booking-time-slots');
        elements.timeSlotFeedback = document.getElementById('edit-booking-time-slot-feedback');
        elements.availabilityFeedback = document.getElementById('edit-booking-availability-feedback');
        elements.editFeedback = document.getElementById('edit-booking-feedback');
        elements.submit = document.getElementById('submit-edit-booking');
    }

    /**
     * Normalize a positive integer ID.
     *
     * @param {number|string|null} value ID value.
     * @returns {number|null} Normalized ID.
     */
    function normalizeId(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }

        const id = Number(value);
        return Number.isInteger(id) && id > 0 ? id : null;
    }

    /**
     * Validate a YYYY-MM-DD date.
     *
     * @param {string} value Date value.
     * @returns {boolean} Whether the date is valid.
     */
    function isValidDate(value) {
        if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return false;
        }

        const parts = value.split('-').map(Number);
        const date = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));

        return date.getUTCFullYear() === parts[0]
            && date.getUTCMonth() === parts[1] - 1
            && date.getUTCDate() === parts[2];
    }

    /**
     * Normalize an API response.
     *
     * @param {Object} response API response.
     * @returns {Object} Normalized response.
     */
    function normalizeResponse(response) {
        const helper = window.App.Core && window.App.Core.Response;

        if (helper && typeof helper.normalize === 'function') {
            return helper.normalize(response);
        }

        return response || {};
    }

    /**
     * Extract the API response payload.
     *
     * @param {*} response API response.
     * @returns {*} Response data.
     */
    function getData(response) {
        const normalized = normalizeResponse(response);
        const helper = window.App.Core && window.App.Core.Response;

        if (helper && typeof helper.getData === 'function') {
            return helper.getData(normalized);
        }

        return normalized.data ?? normalized;
    }

    /**
     * Extract a list from supported response shapes.
     *
     * @param {*} data Response payload.
     * @returns {Array<Object>} Records.
     */
    function getList(data) {
        if (Array.isArray(data)) {
            return data;
        }

        if (!data || typeof data !== 'object') {
            return [];
        }

        for (const key of ['items', 'data', 'bookings', 'user_list']) {
            if (Array.isArray(data[key])) {
                return data[key];
            }
        }

        return [];
    }

    /**
     * Extract a useful error message.
     *
     * @param {*} response API response or jqXHR.
     * @param {string} fallback Fallback message.
     * @returns {string} Error message.
     */
    function getErrorMessage(response, fallback) {
        const helper = window.App.Core && window.App.Core.Response;

        if (helper && typeof helper.getErrorMessage === 'function') {
            const message = helper.getErrorMessage(response);

            if (message) {
                return message;
            }
        }

        const data = response?.responseJSON || response;

        return data?.error?.message || data?.message || fallback;
    }

    /**
     * Get the booking API base URL.
     *
     * @returns {string} API URL.
     */
    function getBookingsUrl() {
        return (
            elements.page?.dataset.bookingsApiUrl
            || elements.page?.dataset.apiUrl
            || '/ins3064/finalterm/campus-booking/public/api/bookings'
        ).replace(/\/+$/, '');
    }

    /**
     * Get the current-user booking endpoint.
     *
     * @returns {string} API URL.
     */
    function getMineUrl() {
        return elements.page?.dataset.myBookingsApiUrl
            || getBookingsUrl() + '/mine';
    }

    /**
     * Display page feedback.
     *
     * @param {string} message Feedback text.
     * @param {string} type Bootstrap alert type.
     */
    function showPageFeedback(message, type) {
        if (!elements.feedback) {
            if (message) {
                window.alert(message);
            }
            return;
        }

        elements.feedback.className = 'alert alert-' + type;
        elements.feedback.textContent = message;
        elements.feedback.hidden = !message;
    }

    /**
     * Display edit-modal feedback.
     *
     * @param {string} message Feedback text.
     * @param {string} type Bootstrap alert type.
     */
    function showEditFeedback(message, type) {
        if (!elements.editFeedback) {
            return;
        }

        elements.editFeedback.className = message
            ? 'alert alert-' + type
            : 'alert d-none';

        elements.editFeedback.textContent = message;
        elements.editFeedback.hidden = !message;
    }

    function hideEditFeedback() {
        showEditFeedback('', 'info');
    }

    /**
     * Display feedback beneath the edit time-slot choices.
     *
     * @param {string} message Feedback text.
     * @param {string} type Bootstrap alert type.
     */
    function showSlotFeedback(message, type) {
        if (!elements.timeSlotFeedback) {
            return;
        }

        elements.timeSlotFeedback.className = message
            ? 'alert alert-' + type
            : 'alert d-none';

        elements.timeSlotFeedback.textContent = message;
        elements.timeSlotFeedback.hidden = !message;
    }

    /**
     * Display availability feedback.
     *
     * @param {string} message Feedback text.
     * @param {string} type Bootstrap alert type.
     */
    function showAvailabilityFeedback(message, type) {
        if (!elements.availabilityFeedback) {
            return;
        }

        elements.availabilityFeedback.className = message
            ? 'alert alert-' + type
            : 'alert d-none';

        elements.availabilityFeedback.textContent = message;
        elements.availabilityFeedback.hidden = !message;
    }

    /**
     * Render a message in the time-slot container.
     *
     * @param {string} message Message to display.
     */
    function renderSlotMessage(message) {
        if (!elements.timeSlots) {
            return;
        }

        const paragraph = document.createElement('p');
        paragraph.className = 'text-muted mb-0';
        paragraph.textContent = message;
        elements.timeSlots.replaceChildren(paragraph);
    }

    /**
     * Format a date for display.
     *
     * @param {string|null} value Date value.
     * @returns {string} Display date.
     */
    function formatDate(value) {
        if (!value) {
            return '—';
        }

        const date = String(value).slice(0, 10);
        return isValidDate(date) ? date : '—';
    }

    /**
     * Find a resource name by ID.
     *
     * @param {number|string} resourceId Resource ID.
     * @returns {string} Resource name or fallback.
     */
    function getResourceName(resourceId) {
        const id = normalizeId(resourceId);

        const resource = state.resources.find(function (item) {
            return normalizeId(item.id ?? item.resource_id) === id;
        });

        return resource
            ? String(resource.name || resource.resource_name || ('Resource #' + id))
            : (id ? 'Resource #' + id : '—');
    }

    /**
     * Find a time-slot record by ID.
     *
     * @param {number|string} slotId Time-slot ID.
     * @returns {Object|null} Time-slot record.
     */
    function findTimeSlot(slotId) {
        const id = normalizeId(slotId);

        return state.timeSlots.find(function (slot) {
            return normalizeId(slot.id ?? slot.time_slot_id) === id;
        }) || null;
    }

    /**
     * Format a booking's time slot.
     *
     * @param {Object} booking Booking record.
     * @returns {string} Display time.
     */
    function getBookingTime(booking) {
        const slot = findTimeSlot(booking.time_slot_id);

        if (slot) {
            return String(slot.start_time || '—')
                + ' - ' + String(slot.end_time || '—');
        }

        if (booking.start_time || booking.end_time) {
            return String(booking.start_time || '—')
                + ' - ' + String(booking.end_time || '—');
        }

        return '—';
    }

    /**
     * Determine whether a booking can be edited or cancelled.
     *
     * @param {Object} booking Booking record.
     * @returns {boolean} Whether the action is allowed.
     */
    function canEdit(booking) {
        return ['pending', 'approved'].includes(
            String(booking.status || '').toLowerCase()
        );
    }

    /**
     * Create a table cell using text content.
     *
     * @param {string} value Cell text.
     * @returns {HTMLTableCellElement} Table cell.
     */
    function createCell(value) {
        const cell = document.createElement('td');
        cell.textContent = value;
        return cell;
    }

    /**
     * Create an action button.
     *
     * @param {string} label Button label.
     * @param {string} className Button classes.
     * @param {string} dataAttribute Data attribute name.
     * @param {number} bookingId Booking ID.
     * @returns {HTMLButtonElement} Action button.
     */
    function createActionButton(label, className, dataAttribute, bookingId) {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = className;
        button.dataset[dataAttribute] = String(bookingId);
        button.textContent = label;

        return button;
    }

    /**
     * Render booking history.
     *
     * @param {Array<Object>} bookings Booking records.
     */
    function renderBookings(bookings) {
        if (!elements.tableBody) {
            return;
        }

        const fragment = document.createDocumentFragment();
        let renderedCount = 0;

        bookings.forEach(function (booking) {
            const id = normalizeId(booking.id ?? booking.booking_id);

            if (!id) {
                return;
            }

            const row = document.createElement('tr');
            const status = String(booking.status || 'unknown');
            const normalizedStatus = status.toLowerCase();

            const statusBadge = document.createElement('span');
            statusBadge.className = 'badge text-bg-secondary';
            statusBadge.textContent = status;

            if (['approved', 'confirmed'].includes(normalizedStatus)) {
                statusBadge.className = 'badge text-bg-success';
            } else if (normalizedStatus === 'pending') {
                statusBadge.className = 'badge text-bg-warning';
            } else if (['rejected', 'cancelled'].includes(normalizedStatus)) {
                statusBadge.className = 'badge text-bg-danger';
            }

            row.appendChild(createCell(String(id)));
            row.appendChild(createCell(getResourceName(booking.resource_id)));
            row.appendChild(createCell(formatDate(
                booking.booking_date || booking.slot_date
            )));
            row.appendChild(createCell(getBookingTime(booking)));

            const statusCell = document.createElement('td');
            statusCell.appendChild(statusBadge);
            row.appendChild(statusCell);

            row.appendChild(createCell(
                booking.created_at
                    ? String(booking.created_at).replace('T', ' ').slice(0, 19)
                    : '—'
            ));

            const actions = document.createElement('td');

            if (canEdit(booking)) {
                const actionGroup = document.createElement('div');
                actionGroup.className = 'd-flex flex-wrap gap-2';

                const editButton = createActionButton(
                    'Edit',
                    'btn btn-sm btn-outline-primary',
                    'editBookingId',
                    id
                );

                const cancelButton = createActionButton(
                    state.cancellingIds.has(id) ? 'Cancelling...' : 'Cancel',
                    'btn btn-sm btn-outline-danger',
                    'cancelBookingId',
                    id
                );

                cancelButton.disabled = state.cancellingIds.has(id);

                actionGroup.appendChild(editButton);
                actionGroup.appendChild(cancelButton);
                actions.appendChild(actionGroup);
            } else {
                actions.textContent = '—';
            }

            row.appendChild(actions);
            fragment.appendChild(row);
            renderedCount += 1;
        });

        elements.tableBody.replaceChildren(fragment);

        if (elements.empty) {
            elements.empty.classList.toggle('d-none', renderedCount > 0);
            elements.empty.hidden = renderedCount > 0;
        }
    }

    /**
     * Load resources for history display and editing.
     *
     * @returns {jqXHR|null} Resource request.
     */
    function loadResources() {
        const api = window.App.Pages.Resources?.Resources;

        if (!api || typeof api.list !== 'function') {
            return null;
        }

        let request;

        try {
            request = api.list({});
        } catch (error) {
            return null;
        }

        request.done(function (response) {
            const data = getData(response);

            state.resources = getList(data).filter(function (resource) {
                return normalizeId(resource.id ?? resource.resource_id) !== null;
            });

            renderBookings(state.bookings);
            renderEditResources();
        });

        return request;
    }

    /**
     * Load bookings for the authenticated user.
     *
     * @returns {jqXHR|null} Booking request.
     */
    function loadBookings() {
        const ajax = window.App.Core?.Ajax;

        if (!ajax || typeof ajax.get !== 'function') {
            showPageFeedback('Booking service is unavailable.', 'danger');
            return null;
        }

        const requestId = ++state.requestId;
        state.loading = true;

        if (elements.refresh) {
            elements.refresh.disabled = true;
        }

        if (elements.tableBody) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');

            cell.colSpan = 7;
            cell.className = 'text-center text-muted';
            cell.textContent = 'Loading bookings...';

            row.appendChild(cell);
            elements.tableBody.replaceChildren(row);
        }

        let request;

        try {
            request = ajax.get(getMineUrl());
        } catch (error) {
            state.loading = false;

            if (elements.refresh) {
                elements.refresh.disabled = false;
            }

            showPageFeedback('Unable to load your bookings.', 'danger');
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.requestId) {
                return;
            }

            state.bookings = getList(getData(response));
            renderBookings(state.bookings);
        });

        request.fail(function (xhr) {
            if (requestId !== state.requestId) {
                return;
            }

            state.bookings = [];
            renderBookings([]);
            showPageFeedback(
                getErrorMessage(xhr, 'Unable to load your bookings.'),
                'danger'
            );
        });

        request.always(function () {
            if (requestId !== state.requestId) {
                return;
            }

            state.loading = false;

            if (elements.refresh) {
                elements.refresh.disabled = false;
            }
        });

        return request;
    }

    /**
     * Render active resources in the edit form.
     */
    function renderEditResources() {
        if (!elements.resource) {
            return;
        }

        const currentValue = elements.resource.value;
        const fragment = document.createDocumentFragment();
        const placeholder = document.createElement('option');

        placeholder.value = '';
        placeholder.textContent = 'Select a resource';
        fragment.appendChild(placeholder);

        state.resources.forEach(function (resource) {
            const id = normalizeId(resource.id ?? resource.resource_id);

            if (!id) {
                return;
            }

            const option = document.createElement('option');
            const name = resource.name || resource.resource_name || ('Resource #' + id);

            option.value = String(id);
            option.textContent = resource.location_name
                ? name + ' — ' + resource.location_name
                : name;

            fragment.appendChild(option);
        });

        elements.resource.replaceChildren(fragment);

        if (currentValue) {
            elements.resource.value = currentValue;
        }
    }

    /**
     * Render edit time-slot choices.
     *
     * @param {number|null} selectedId Selected slot ID.
     */
    function renderEditTimeSlots(selectedId) {
        if (!elements.timeSlots) {
            return;
        }

        if (state.timeSlots.length === 0) {
            renderSlotMessage('No active time slots are available for this date.');
            return;
        }

        const fragment = document.createDocumentFragment();

        state.timeSlots.forEach(function (slot) {
            const id = normalizeId(slot.id ?? slot.time_slot_id);

            if (!id) {
                return;
            }

            const button = document.createElement('button');
            const selected = id === selectedId;

            button.type = 'button';
            button.className = 'btn btn-outline-primary booking-time-slot'
                + (selected ? ' active' : '');
            button.dataset.editTimeSlotId = String(id);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.textContent = String(slot.start_time || '')
                + ' - ' + String(slot.end_time || '');

            fragment.appendChild(button);
        });

        elements.timeSlots.replaceChildren(fragment);
    }

    /**
     * Load active time slots for the edit date.
     *
     * @param {number|null} preferredSlotId Slot to select if present.
     * @returns {jqXHR|null} Time-slot request.
     */
    function loadEditTimeSlots(preferredSlotId) {
        const api = window.App.Pages.TimeSlots?.Api;
        const date = elements.date?.value || '';
        const requestId = ++state.slotRequestId;

        state.timeSlots = [];
        state.editPreferredSlotId = normalizeId(preferredSlotId);

        if (!isValidDate(date)) {
            renderSlotMessage('Select a valid booking date.');
            return null;
        }

        if (!api || typeof api.list !== 'function') {
            renderSlotMessage('Time-slot service is unavailable.');
            return null;
        }

        renderSlotMessage('Loading time slots...');

        let request;

        try {
            request = api.list({
                slot_date: date,
                is_active: 1
            });
        } catch (error) {
            renderSlotMessage('Unable to load time slots.');
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.slotRequestId) {
                return;
            }

            state.timeSlots = getList(getData(response)).filter(function (slot) {
                return normalizeId(slot.id ?? slot.time_slot_id) !== null
                    && (!slot.slot_date || String(slot.slot_date).slice(0, 10) === date);
            });

            const preferredId = state.editPreferredSlotId;
            const hasPreferred = state.timeSlots.some(function (slot) {
                return normalizeId(slot.id ?? slot.time_slot_id) === preferredId;
            });

            const selectedId = hasPreferred ? preferredId : null;

            if (elements.timeSlotId) {
                elements.timeSlotId.value = selectedId ? String(selectedId) : '';
            }

            renderEditTimeSlots(selectedId);

            if (selectedId) {
                showAvailabilityFeedback(
                    'The original time slot is selected.',
                    'info'
                );
            }
        });

        request.fail(function (xhr) {
            if (requestId !== state.slotRequestId) {
                return;
            }

            renderSlotMessage(
                getErrorMessage(xhr, 'Unable to load time slots.')
            );
        });

        return request;
    }

    /**
     * Get a booking by ID from the current history.
     *
     * @param {number} bookingId Booking ID.
     * @returns {Object|null} Booking record.
     */
    function findBooking(bookingId) {
        return state.bookings.find(function (booking) {
            return normalizeId(booking.id ?? booking.booking_id) === bookingId;
        }) || null;
    }

    /**
     * Show the edit modal.
     *
     * @param {Object} booking Booking record.
     */
    function showEditModal(booking) {
        if (!elements.modal || !window.bootstrap?.Modal) {
            showPageFeedback('Booking editor is unavailable.', 'danger');
            return;
        }

        state.editingBooking = booking;
        hideEditFeedback();

        elements.id.value = String(booking.id ?? booking.booking_id);
        renderEditResources();

        elements.resource.value = String(booking.resource_id || '');
        elements.date.value = formatDate(
            booking.booking_date || booking.slot_date || booking.time_slot?.slot_date
        ) === '—'
            ? ''
            : formatDate(
                booking.booking_date || booking.slot_date || booking.time_slot?.slot_date
            );

        elements.purpose.value = String(booking.purpose || '');

        if (elements.date) {
            elements.date.min = new Date().toLocaleDateString('en-CA');
        }

        if (elements.timeSlotId) {
            elements.timeSlotId.value = '';
        }

        showSlotFeedback('', 'info');
        showAvailabilityFeedback('', 'info');

        loadEditTimeSlots(normalizeId(booking.time_slot_id));

        window.bootstrap.Modal.getOrCreateInstance(elements.modal).show();
    }

    /**
     * Open the editor and retrieve the latest booking record.
     *
     * @param {number|string} rawId Booking ID.
     * @returns {jqXHR|null} Booking request.
     */
    function openEditBooking(rawId) {
        const id = normalizeId(rawId);
        const ajax = window.App.Core?.Ajax;

        if (!id || !ajax || typeof ajax.get !== 'function') {
            showPageFeedback('Unable to open this booking.', 'danger');
            return null;
        }

        const booking = findBooking(id);

        if (booking && !canEdit(booking)) {
            showPageFeedback('This booking can no longer be edited.', 'warning');
            return null;
        }

        let request;

        try {
            request = ajax.get(getBookingsUrl() + '/' + id);
        } catch (error) {
            showPageFeedback('Unable to open this booking.', 'danger');
            return null;
        }

        request.done(function (response) {
            const data = getData(response);
            const record = data?.booking || data?.item || data?.get || data;

            if (!record || normalizeId(record.id ?? record.booking_id) !== id) {
                showPageFeedback('Booking details could not be loaded.', 'danger');
                return;
            }

            if (!canEdit(record)) {
                showPageFeedback('This booking can no longer be edited.', 'warning');
                return;
            }

            showEditModal(record);
        });

        request.fail(function (xhr) {
            showPageFeedback(
                getErrorMessage(xhr, 'Unable to load booking details.'),
                'danger'
            );
        });

        return request;
    }

    /**
     * Check availability for a changed selection.
     *
     * @param {number} resourceId Resource ID.
     * @param {number} slotId Time-slot ID.
     * @param {string} date Booking date.
     * @returns {jqXHR|null} Availability request.
     */
    function checkEditAvailability(resourceId, slotId, date) {
        const api = window.App.Pages.Bookings?.Availability;

        if (!api || typeof api.check !== 'function') {
            showAvailabilityFeedback('Availability service is unavailable.', 'danger');
            return null;
        }

        showAvailabilityFeedback('Checking resource availability...', 'info');

        let request;

        try {
            request = api.check(resourceId, slotId, date);
        } catch (error) {
            showAvailabilityFeedback('Unable to check availability.', 'danger');
            return null;
        }

        request.done(function (response) {
            const data = getData(response) || {};

            if (data.available === true || data.is_available === true) {
                showAvailabilityFeedback('Resource is available.', 'success');
            } else if (data.available === false || data.is_available === false) {
                showAvailabilityFeedback(
                    'This resource is not available for the selected time slot.',
                    'warning'
                );
            } else {
                showAvailabilityFeedback(
                    'Availability could not be confirmed. The server will validate the booking.',
                    'warning'
                );
            }
        });

        request.fail(function (xhr) {
            showAvailabilityFeedback(
                getErrorMessage(xhr, 'Unable to check availability.'),
                'danger'
            );
        });

        return request;
    }

    /**
     * Handle selecting an edit time slot.
     *
     * @param {number|string} rawId Time-slot ID.
     */
    function selectEditTimeSlot(rawId) {
        const slotId = normalizeId(rawId);

        const slot = state.timeSlots.find(function (item) {
            return normalizeId(item.id ?? item.time_slot_id) === slotId;
        });

        if (!slot || !elements.timeSlotId) {
            return;
        }

        elements.timeSlotId.value = String(slotId);
        renderEditTimeSlots(slotId);

        const original = state.editingBooking;
        const unchanged = original
            && normalizeId(original.resource_id) === normalizeId(elements.resource.value)
            && normalizeId(original.time_slot_id) === slotId
            && formatDate(original.booking_date || original.slot_date) === elements.date.value;

        if (unchanged) {
            showAvailabilityFeedback('The original time slot is unchanged.', 'info');
            return;
        }

        checkEditAvailability(
            normalizeId(elements.resource.value),
            slotId,
            elements.date.value
        );
    }

    /**
     * Validate the edit form.
     *
     * @returns {boolean} Whether the form is valid.
     */
    function validateEditForm() {
        const resourceId = normalizeId(elements.resource?.value);
        const date = elements.date?.value || '';
        const purpose = elements.purpose?.value.trim() || '';
        const slotId = normalizeId(elements.timeSlotId?.value);

        const validResource = resourceId !== null
            && state.resources.some(function (resource) {
                return normalizeId(resource.id ?? resource.resource_id) === resourceId;
            });

        const validDate = isValidDate(date)
            && (!elements.date.min || date >= elements.date.min);

        const validPurpose = purpose.length > 0 && purpose.length <= 1000;

        const validSlot = slotId !== null
            && state.timeSlots.some(function (slot) {
                return normalizeId(slot.id ?? slot.time_slot_id) === slotId;
            });

        elements.resource?.classList.toggle('is-invalid', !validResource);
        elements.date?.classList.toggle('is-invalid', !validDate);
        elements.purpose?.classList.toggle('is-invalid', !validPurpose);

        return validResource && validDate && validPurpose && validSlot;
    }

    /**
     * Submit booking updates.
     *
     * @param {SubmitEvent} event Form submit event.
     * @returns {jqXHR|null} Update request.
     */
    function submitEditBooking(event) {
        event.preventDefault();

        if (state.submitting || !state.editingBooking) {
            return null;
        }

        hideEditFeedback();

        if (!validateEditForm()) {
            showEditFeedback('Please complete all required fields correctly.', 'warning');
            return null;
        }

        const original = state.editingBooking;
        const resourceId = normalizeId(elements.resource.value);
        const slotId = normalizeId(elements.timeSlotId.value);
        const date = elements.date.value;
        const purpose = elements.purpose.value.trim();

        const unchanged = normalizeId(original.resource_id) === resourceId
            && normalizeId(original.time_slot_id) === slotId
            && formatDate(original.booking_date || original.slot_date) === date
            && String(original.purpose || '').trim() === purpose;

        if (unchanged) {
            showEditFeedback('No changes to save.', 'info');
            return null;
        }

        const ajax = window.App.Core?.Ajax;

        if (!ajax || typeof ajax.put !== 'function') {
            showEditFeedback('Booking service is unavailable.', 'danger');
            return null;
        }

        const payload = {
            resource_id: resourceId,
            time_slot_id: slotId,
            booking_date: date,
            purpose
        };

        state.submitting = true;

        if (elements.submit) {
            elements.submit.disabled = true;
            elements.submit.textContent = 'Saving...';
        }

        let request;

        try {
            request = ajax.put(
                getBookingsUrl() + '/' + normalizeId(original.id ?? original.booking_id),
                payload
            );
        } catch (error) {
            state.submitting = false;
            showEditFeedback('Unable to update the booking.', 'danger');
            restoreEditSubmitButton();
            return null;
        }

        request.done(function (response) {
            const data = getData(response);

            if (elements.modal && window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(elements.modal).hide();
            }

            showPageFeedback(
                response?.message || data?.message || 'Booking updated successfully.',
                'success'
            );

            loadBookings();
        });

        request.fail(function (xhr) {
            showEditFeedback(
                getErrorMessage(xhr, 'Unable to update the booking.'),
                'danger'
            );
        });

        request.always(function () {
            state.submitting = false;
            restoreEditSubmitButton();
        });

        return request;
    }

    function restoreEditSubmitButton() {
        if (!elements.submit) {
            return;
        }

        elements.submit.disabled = false;
        elements.submit.textContent =
            elements.submit.dataset.defaultText || 'Save changes';
    }

    /**
     * Cancel a booking after user confirmation.
     *
     * @param {number|string} rawId Booking ID.
     * @param {HTMLButtonElement} button Cancel button.
     * @returns {jqXHR|null} Cancellation request.
     */
    function cancelBooking(rawId, button) {
        const bookingId = normalizeId(rawId);
        const ajax = window.App.Core?.Ajax;

        if (!bookingId || !button || state.cancellingIds.has(bookingId)) {
            return null;
        }

        const booking = findBooking(bookingId);

        if (!booking || !canEdit(booking)) {
            showPageFeedback('This booking can no longer be cancelled.', 'warning');
            loadBookings();
            return null;
        }

        if (!ajax || typeof ajax.patch !== 'function') {
            showPageFeedback('Booking cancellation is unavailable.', 'danger');
            return null;
        }

        if (!window.confirm(
            'Cancel booking #' + bookingId + '? This action cannot be undone.'
        )) {
            return null;
        }

        state.cancellingIds.add(bookingId);
        button.disabled = true;
        button.textContent = 'Cancelling...';

        let request;

        try {
            request = ajax.patch(
                getBookingsUrl() + '/' + bookingId + '/cancel',
                {}
            );
        } catch (error) {
            state.cancellingIds.delete(bookingId);
            button.disabled = false;
            button.textContent = 'Cancel';
            showPageFeedback('Unable to cancel the booking.', 'danger');
            return null;
        }

        request.done(function (response) {
            const data = getData(response);

            showPageFeedback(
                response?.message || data?.message || 'Booking cancelled successfully.',
                'success'
            );

            loadBookings();
        });

        request.fail(function (xhr) {
            showPageFeedback(
                getErrorMessage(xhr, 'Unable to cancel this booking. It may no longer be cancellable.'),
                'danger'
            );
        });

        request.always(function () {
            state.cancellingIds.delete(bookingId);
            button.disabled = false;
            button.textContent = 'Cancel';
        });

        return request;
    }

    /**
     * Bind history and edit-modal events.
     */
    function bindEvents() {
        elements.refresh?.addEventListener('click', loadBookings);

        elements.tableBody?.addEventListener('click', function (event) {
            const target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            const editButton = target.closest('[data-edit-booking-id]');

            if (editButton) {
                openEditBooking(editButton.dataset.editBookingId);
                return;
            }

            const cancelButton = target.closest('[data-cancel-booking-id]');

            if (cancelButton) {
                cancelBooking(cancelButton.dataset.cancelBookingId, cancelButton);
            }
        });

        elements.form?.addEventListener('submit', submitEditBooking);

        elements.date?.addEventListener('change', function () {
            if (elements.timeSlotId) {
                elements.timeSlotId.value = '';
            }

            showAvailabilityFeedback('', 'info');
            loadEditTimeSlots(null);
        });

        elements.resource?.addEventListener('change', function () {
            if (elements.timeSlotId) {
                elements.timeSlotId.value = '';
            }

            showAvailabilityFeedback('', 'info');
        });

        elements.timeSlots?.addEventListener('click', function (event) {
            const target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            const button = target.closest('[data-edit-time-slot-id]');

            if (!button) {
                return;
            }

            selectEditTimeSlot(button.dataset.editTimeSlotId);
        });

        elements.modal?.addEventListener('hidden.bs.modal', function () {
            state.editingBooking = null;
            state.timeSlots = [];
            state.slotRequestId += 1;

            elements.form?.reset();
            hideEditFeedback();
            showSlotFeedback('', 'info');
            showAvailabilityFeedback('', 'info');
        });
    }

    /**
     * Initialize booking history and editing.
     */
    function init() {
        if (!document.getElementById('bookingsPage')) {
            return;
        }

        cacheElements();

        if (!elements.tableBody) {
            return;
        }

        if (elements.submit) {
            elements.submit.dataset.defaultText =
                elements.submit.textContent.trim() || 'Save changes';
        }

        bindEvents();
        loadResources();
        loadBookings();
    }

    window.App.Pages.Bookings.History = {
        init,
        loadBookings,
        openEditBooking,
        cancelBooking
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})(window, document);