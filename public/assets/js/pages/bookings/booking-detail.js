
'use strict';

(function (window, document) {
    const page = document.getElementById('bookingDetailPage');

    if (!page) {
        return;
    }

    const elements = {
        feedback: document.getElementById('booking-detail-feedback'),
        loading: document.getElementById('booking-detail-loading'),
        content: document.getElementById('booking-detail-content'),
        subtitle: document.getElementById('booking-detail-subtitle'),
        information: document.getElementById('booking-detail-information'),
        resource: document.getElementById('booking-detail-resource'),
        time: document.getElementById('booking-detail-time'),
        approval: document.getElementById('booking-detail-approval'),
        approvalHistory: document.getElementById('booking-detail-approval-history'),
        actions: document.getElementById('booking-detail-actions'),
        actionNote: document.getElementById('booking-detail-action-note')
    };

    const state = {
        booking: null,
        resource: null,
        timeSlot: null,
        requestId: 0,
        cancelling: false
    };

    const apiUrl = String(page.dataset.apiUrl || '').replace(/\/+$/, '');
    const baseUrl = String(page.dataset.baseUrl || '').replace(/\/+$/, '');
    const bookingId = normalizeId(page.dataset.bookingId);

    /**
     * Normalize a positive integer ID.
     *
     * @param {number|string|null|undefined} value ID value.
     * @returns {number|null} Normalized ID.
     */
    function normalizeId(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }

        const id = Number(value);

        return Number.isSafeInteger(id) && id > 0 ? id : null;
    }

    /**
     * Extract the payload from the shared API response format.
     *
     * @param {*} response API response.
     * @returns {*} Response payload.
     */
    function getData(response) {
        const helper = window.App?.Core?.Response;

        if (helper && typeof helper.normalize === 'function') {
            response = helper.normalize(response);
        }

        if (helper && typeof helper.getData === 'function') {
            return helper.getData(response);
        }

        return response?.data ?? response;
    }

    /**
     * Extract an error message.
     *
     * @param {*} response API response or jqXHR.
     * @param {string} fallback Fallback message.
     * @returns {string} Error message.
     */
    function getErrorMessage(response, fallback) {
        const helper = window.App?.Core?.Response;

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
     * Show page feedback.
     *
     * @param {string} message Feedback text.
     * @param {'success'|'danger'|'warning'|'info'} type Alert type.
     */
    function showFeedback(message, type) {
        elements.feedback.className = 'alert alert-' + type;
        elements.feedback.textContent = message;
        elements.feedback.hidden = !message;
    }

    /**
     * Add a safely rendered label/value pair.
     *
     * @param {HTMLElement} container Destination definition list.
     * @param {string} label Field label.
     * @param {*} value Field value.
     */
    function addField(container, label, value) {
        const term = document.createElement('dt');
        term.className = 'col-sm-4';
        term.textContent = label;

        const description = document.createElement('dd');
        description.className = 'col-sm-8';
        description.textContent = displayValue(value);

        container.append(term, description);
    }

    /**
     * Format a field value without rendering HTML.
     *
     * @param {*} value Value to display.
     * @returns {string} Display value.
     */
    function displayValue(value) {
        if (value === null || value === undefined || value === '') {
            return '—';
        }

        if (typeof value === 'boolean') {
            return value ? 'Yes' : 'No';
        }

        if (typeof value === 'object') {
            return JSON.stringify(value);
        }

        return String(value);
    }

    /**
     * Format a date or timestamp.
     *
     * @param {*} value Date value.
     * @returns {string} Display date.
     */
    function formatDateTime(value) {
        if (!value) {
            return '—';
        }

        const date = new Date(String(value));

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return date.toLocaleString();
    }

    /**
     * Resolve the booking date.
     *
     * @param {Object} booking Booking record.
     * @returns {string} Booking date.
     */
    function bookingDate(booking) {
        return displayValue(
            booking.booking_date
            || booking.slot_date
            || booking.time_slot?.slot_date
        );
    }

    /**
     * Resolve the resource record embedded in the booking.
     *
     * @param {Object} booking Booking record.
     * @returns {Object} Resource record or empty object.
     */
    function resourceRecord(booking) {
        return booking.resource
            || booking.resource_details
            || booking.resource_information
            || {};
    }

    /**
     * Resolve the time-slot record embedded in the booking.
     *
     * @param {Object} booking Booking record.
     * @returns {Object} Time-slot record or empty object.
     */
    function timeSlotRecord(booking) {
        return booking.time_slot
            || booking.timeSlot
            || booking.slot
            || {};
    }

    /**
     * Render booking information.
     *
     * @param {Object} booking Booking record.
     */
    function renderBookingInformation(booking) {
        elements.information.replaceChildren();

        addField(elements.information, 'Booking ID', booking.id ?? booking.booking_id);
        addField(elements.information, 'Status', booking.status);
        addField(elements.information, 'Purpose', booking.purpose);
        addField(elements.information, 'Created', formatDateTime(booking.created_at));
        addField(elements.information, 'Last updated', formatDateTime(booking.updated_at));

        elements.subtitle.textContent =
            'Booking #' + displayValue(booking.id ?? booking.booking_id);
    }

    /**
     * Render resource information.
     *
     * @param {Object} booking Booking record.
     */
    function renderResourceInformation(booking) {
        const resource = resourceRecord(booking);
        const type = resource.resource_type || resource.type || {};
        const location = resource.location || {};

        elements.resource.replaceChildren();

        addField(
            elements.resource,
            'Resource',
            resource.name || resource.resource_name || booking.resource_name
        );
        addField(
            elements.resource,
            'Resource ID',
            resource.id ?? resource.resource_id ?? booking.resource_id
        );
        addField(
            elements.resource,
            'Type',
            type.name || resource.resource_type_name || booking.resource_type_name
        );
        addField(
            elements.resource,
            'Location',
            location.name || resource.location_name || booking.location_name
        );
        addField(
            elements.resource,
            'Description',
            resource.description || booking.resource_description
        );
    }

    /**
     * Render time and duration information.
     *
     * @param {Object} booking Booking record.
     */
    function renderTimeInformation(booking) {
        const slot = timeSlotRecord(booking);

        elements.time.replaceChildren();

        addField(elements.time, 'Booking date', bookingDate(booking));
        addField(
            elements.time,
            'Time slot',
            slot.name || slot.label || booking.time_slot_name
        );
        addField(
            elements.time,
            'Start time',
            slot.start_time || booking.start_time
        );
        addField(
            elements.time,
            'End time',
            slot.end_time || booking.end_time
        );
        addField(
            elements.time,
            'Time-slot ID',
            slot.id ?? slot.time_slot_id ?? booking.time_slot_id
        );
    }

    /**
     * Render approval details and any supplied approval history.
     *
     * @param {Object} booking Booking record.
     */
    function renderApprovalInformation(booking) {
        const approval = booking.approval
            || booking.latest_approval
            || booking.approval_details
            || {};

        elements.approval.replaceChildren();

        addField(
            elements.approval,
            'Approval status',
            approval.status || approval.decision || booking.approval_status
                || (String(booking.status || '').toLowerCase() === 'pending'
                    ? 'Pending review'
                    : 'Not provided')
        );
        addField(
            elements.approval,
            'Reviewed by',
            approval.approver_name || approval.reviewer_name
                || booking.approver_name || booking.reviewed_by_name
        );
        addField(
            elements.approval,
            'Reviewer ID',
            approval.approved_by ?? approval.reviewer_id
                ?? booking.approved_by ?? booking.reviewer_id
        );
        addField(
            elements.approval,
            'Reviewed at',
            formatDateTime(
                approval.reviewed_at || approval.approved_at
                || booking.reviewed_at || booking.approved_at
            )
        );
        addField(
            elements.approval,
            'Approval notes',
            approval.notes || approval.comment || booking.approval_notes
        );

        elements.approvalHistory.replaceChildren();

        const history = Array.isArray(booking.approvals)
            ? booking.approvals
            : Array.isArray(booking.approval_history)
                ? booking.approval_history
                : Array.isArray(booking.status_history)
                    ? booking.status_history
                    : [];

        if (history.length === 0) {
            const note = document.createElement('p');
            note.className = 'small text-muted mb-0';
            note.textContent = 'No approval history was provided.';
            elements.approvalHistory.appendChild(note);
            return;
        }

        const heading = document.createElement('h3');
        heading.className = 'h6';
        heading.textContent = 'Approval history';

        const list = document.createElement('ul');
        list.className = 'list-group';

        history.forEach(function (item) {
            const entry = document.createElement('li');
            entry.className = 'list-group-item';

            const decision = item.decision || item.status || item.action || 'Update';
            const actor = item.approver_name || item.actor_name || item.user_name;
            const timestamp = item.reviewed_at || item.created_at || item.updated_at;
            const notes = item.notes || item.comment || item.reason;

            const title = document.createElement('div');
            title.className = 'fw-semibold';
            title.textContent = String(decision);

            const metadata = document.createElement('div');
            metadata.className = 'small text-muted';
            metadata.textContent = [
                actor ? 'By ' + actor : '',
                timestamp ? formatDateTime(timestamp) : ''
            ].filter(Boolean).join(' · ');

            entry.appendChild(title);

            if (metadata.textContent) {
                entry.appendChild(metadata);
            }

            if (notes) {
                const note = document.createElement('p');
                note.className = 'mb-0 mt-2';
                note.textContent = String(notes);
                entry.appendChild(note);
            }

            list.appendChild(entry);
        });

        elements.approvalHistory.append(heading, list);
    }

    /**
     * Create an action button.
     *
     * @param {string} label Button text.
     * @param {string} className Button classes.
     * @param {Function} handler Click handler.
     * @returns {HTMLButtonElement} Button element.
     */
    function createAction(label, className, handler) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.addEventListener('click', handler);
        return button;
    }

    /**
     * Render actions allowed by the current booking status.
     *
     * @param {Object} booking Booking record.
     */
    function renderActions(booking) {
        elements.actions.replaceChildren();
        elements.actionNote.textContent = '';

        const status = String(booking.status || '').toLowerCase();
        const editable = ['pending', 'approved'].includes(status);

        if (editable) {
            elements.actions.appendChild(createAction(
                'Edit booking',
                'btn btn-primary',
                function () {
                    window.location.href = baseUrl + '/bookings';
                }
            ));

            elements.actions.appendChild(createAction(
                state.cancelling ? 'Cancelling...' : 'Cancel booking',
                'btn btn-outline-danger',
                cancelBooking
            ));

            elements.actionNote.textContent =
                'Editing is available from My Bookings. Cancellation requires confirmation.';
            return;
        }

        elements.actionNote.textContent =
            'No edit or cancellation actions are available for this booking status.';
    }

    /**
     * Render all booking detail sections.
     *
     * @param {Object} booking Booking record.
     */
    function renderBooking(booking) {
        state.booking = booking;
        state.resource = resourceRecord(booking);
        state.timeSlot = timeSlotRecord(booking);

        renderBookingInformation(booking);
        renderResourceInformation(booking);
        renderTimeInformation(booking);
        renderApprovalInformation(booking);
        renderActions(booking);

        elements.loading.hidden = true;
        elements.content.hidden = false;
    }

    /**
     * Cancel the current booking.
     */
    function cancelBooking() {
        const ajax = window.App?.Core?.Ajax;
        const booking = state.booking;
        const id = normalizeId(booking?.id ?? booking?.booking_id);

        if (!id || state.cancelling || !['pending', 'approved'].includes(
            String(booking.status || '').toLowerCase()
        )) {
            return;
        }

        if (!ajax || typeof ajax.patch !== 'function') {
            showFeedback('Booking cancellation is unavailable.', 'danger');
            return;
        }

        if (!window.confirm(
            'Cancel booking #' + id + '? This action cannot be undone.'
        )) {
            return;
        }

        state.cancelling = true;
        renderActions(booking);

        let request;

        try {
            request = ajax.patch(apiUrl + '/' + id + '/cancel', {});
        } catch (error) {
            state.cancelling = false;
            renderActions(booking);
            showFeedback('Unable to cancel this booking.', 'danger');
            return;
        }

        request.done(function (response) {
            const data = getData(response);

            showFeedback(
                response?.message || data?.message || 'Booking cancelled successfully.',
                'success'
            );

            loadBooking();
        });

        request.fail(function (xhr) {
            showFeedback(
                getErrorMessage(xhr, 'Unable to cancel this booking.'),
                'danger'
            );
        });

        request.always(function () {
            state.cancelling = false;

            if (state.booking) {
                renderActions(state.booking);
            }
        });
    }

    /**
     * Load the booking detail from the API.
     *
     * @returns {jqXHR|null} Booking request.
     */
    function loadBooking() {
        const ajax = window.App?.Core?.Ajax;

        if (!bookingId || !apiUrl) {
            elements.loading.hidden = true;
            showFeedback('Invalid booking ID.', 'danger');
            return null;
        }

        if (!ajax || typeof ajax.get !== 'function') {
            elements.loading.hidden = true;
            showFeedback('Booking service is unavailable.', 'danger');
            return null;
        }

        const requestId = ++state.requestId;

        elements.loading.hidden = false;
        elements.content.hidden = true;
        showFeedback('', 'info');

        let request;

        try {
            request = ajax.get(apiUrl + '/' + bookingId);
        } catch (error) {
            elements.loading.hidden = true;
            showFeedback('Unable to load booking details.', 'danger');
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.requestId) {
                return;
            }

            const data = getData(response);
            const booking = data?.booking || data?.item || data?.get || data;

            if (!booking || normalizeId(booking.id ?? booking.booking_id) !== bookingId) {
                elements.loading.hidden = true;
                showFeedback('Booking details could not be loaded.', 'danger');
                return;
            }

            renderBooking(booking);
        });

        request.fail(function (xhr) {
            if (requestId !== state.requestId) {
                return;
            }

            elements.loading.hidden = true;
            showFeedback(
                getErrorMessage(xhr, 'Unable to load booking details.'),
                'danger'
            );
        });

        return request;
    }

    loadBooking();
})(window, document);