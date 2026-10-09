'use strict';

/**
 * Campus Service Booking System
 *
 * Booking availability and selection flow.
 *
 * Responsibilities:
 * - Manage booking date selection.
 * - Load active time slots for the selected date.
 * - Manage time-slot selection.
 * - Check resource availability for the selected resource, date, and slot.
 * - Render availability feedback.
 * - Keep booking submission outside this phase.
 */

(function (window) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Bookings =
        window.App.Pages.Bookings || {};

    const state = {
        bookingDate: '',
        timeSlotId: null,
        timeSlots: [],
        loading: false,
        availabilityLoading: false,
        availabilityStatus: null,
        availabilityRequestId: 0
    };

    /**
     * Get the booking page element.
     *
     * @returns {HTMLElement|null} Booking page element.
     */
    function getPageElement() {
        return document.getElementById(
            'bookingsPage'
        );
    }

    /**
     * Get the booking date input.
     *
     * @returns {HTMLElement|null} Booking date input.
     */
    function getDateInput() {
        return document.getElementById(
            'booking-date'
        );
    }

    /**
     * Get the resource input.
     *
     * @returns {HTMLElement|null} Resource input.
     */
    function getResourceInput() {
        return (
            document.getElementById(
                'booking-resource'
            ) ||
            document.getElementById(
                'resource_id'
            ) ||
            document.querySelector(
                '[name="resource_id"]'
            )
        );
    }

    /**
     * Get the time-slot container.
     *
     * @returns {HTMLElement|null} Time-slot container.
     */
    function getTimeSlotContainer() {
        return document.getElementById(
            'booking-time-slots'
        );
    }

    /**
     * Get or create the availability feedback container.
     *
     * @returns {HTMLElement|null} Availability feedback container.
     */
    function getAvailabilityFeedback() {
        const existing =
            document.getElementById(
                'booking-availability-feedback'
            );

        if (existing) {
            return existing;
        }

        const page = getPageElement();
        const slots = getTimeSlotContainer();

        if (!page) {
            return null;
        }

        const feedback =
            document.createElement('div');

        feedback.id =
            'booking-availability-feedback';

        feedback.className =
            'alert d-none';

        feedback.setAttribute(
            'role',
            'status'
        );

        if (slots && slots.parentNode) {
            slots.parentNode.insertBefore(
                feedback,
                slots
            );
        } else {
            page.appendChild(feedback);
        }

        return feedback;
    }

    /**
     * Check whether a date is valid.
     *
     * @param {string} value Booking date.
     * @returns {boolean} Whether the date is valid.
     */
    function isValidDate(value) {
        if (
            typeof value !== 'string' ||
            !/^\d{4}-\d{2}-\d{2}$/.test(value)
        ) {
            return false;
        }

        const parts = value
            .split('-')
            .map(Number);

        const date = new Date(
            Date.UTC(
                parts[0],
                parts[1] - 1,
                parts[2]
            )
        );

        return (
            date.getUTCFullYear() === parts[0] &&
            date.getUTCMonth() === parts[1] - 1 &&
            date.getUTCDate() === parts[2]
        );
    }

    /**
     * Normalize a time-slot ID.
     *
     * @param {number|string} id Time-slot ID.
     * @returns {number} Positive integer ID.
     */
    function normalizeTimeSlotId(id) {
        const normalized = Number(id);

        if (
            !Number.isInteger(normalized) ||
            normalized <= 0
        ) {
            throw new Error(
                'Time slot ID must be a positive integer.'
            );
        }

        return normalized;
    }

    /**
     * Normalize a resource ID.
     *
     * @param {number|string} id Resource ID.
     * @returns {number} Positive integer ID.
     */
    function normalizeResourceId(id) {
        const normalized = Number(id);

        if (
            !Number.isInteger(normalized) ||
            normalized <= 0
        ) {
            throw new Error(
                'Resource ID must be a positive integer.'
            );
        }

        return normalized;
    }

    /**
     * Escape text before inserting it into HTML.
     *
     * @param {string} value Text value.
     * @returns {string} Escaped HTML.
     */
    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Get the selected booking date.
     *
     * @returns {string} Booking date.
     */
    function getBookingDate() {
        return state.bookingDate;
    }

    /**
     * Reset availability state.
     */
    function resetAvailability() {
        state.availabilityRequestId += 1;
        state.availabilityLoading = false;
        state.availabilityStatus = null;

        hideAvailabilityFeedback();
    }

    /**
     * Set the booking date.
     *
     * @param {string} value Booking date.
     */
    function setBookingDate(value) {
        state.bookingDate =
            typeof value === 'string'
                ? value.trim()
                : '';

        state.timeSlotId = null;
        state.timeSlots = [];

        resetAvailability();
    }

    /**
     * Get the selected time-slot ID.
     *
     * @returns {number|null} Time-slot ID.
     */
    function getTimeSlotId() {
        return state.timeSlotId;
    }

    /**
     * Set the selected time-slot ID.
     *
     * @param {number|string|null} id Time-slot ID.
     */
    function setTimeSlotId(id) {
        if (
            id === null ||
            id === ''
        ) {
            state.timeSlotId = null;
            resetAvailability();

            return;
        }

        const normalized =
            normalizeTimeSlotId(id);

        const exists =
            state.timeSlots.some(
                function (timeSlot) {
                    return Number(
                        timeSlot.id
                    ) === normalized;
                }
            );

        if (!exists) {
            throw new Error(
                'Selected time slot is not available.'
            );
        }

        state.timeSlotId = normalized;
        resetAvailability();
    }

    /**
     * Render one time slot.
     *
     * @param {Object} timeSlot Time-slot data.
     * @returns {string} Rendered HTML.
     */
    function renderTimeSlot(timeSlot) {
        const id =
            normalizeTimeSlotId(
                timeSlot.id
            );

        const start =
            escapeHtml(
                timeSlot.start_time || ''
            );

        const end =
            escapeHtml(
                timeSlot.end_time || ''
            );

        const active =
            id === state.timeSlotId;

        return `
            <button
                type="button"
                class="btn btn-outline-primary booking-time-slot${active ? ' active' : ''}"
                data-booking-time-slot-id="${id}"
                aria-pressed="${active ? 'true' : 'false'}"
            >
                ${start} - ${end}
            </button>
        `;
    }

    /**
     * Render time slots.
     *
     * @param {Array<Object>} timeSlots Time-slot data.
     */
    function renderTimeSlots(timeSlots) {
        const container =
            getTimeSlotContainer();

        if (!container) {
            return;
        }

        if (!timeSlots.length) {
            renderTimeSlotMessage(
                'No active time slots are available for this date.'
            );

            return;
        }

        container.innerHTML =
            timeSlots
                .map(renderTimeSlot)
                .join('');
    }

    /**
     * Render time-slot loading state.
     */
    function renderTimeSlotLoading() {
        const container =
            getTimeSlotContainer();

        if (!container) {
            return;
        }

        container.innerHTML = `
            <div class="text-muted">
                Loading available time slots...
            </div>
        `;
    }

    /**
     * Render a time-slot message.
     *
     * @param {string} message Feedback message.
     */
    function renderTimeSlotMessage(message) {
        const container =
            getTimeSlotContainer();

        if (!container) {
            return;
        }

        container.innerHTML = `
            <div class="text-muted">
                ${escapeHtml(message)}
            </div>
        `;
    }

    /**
     * Extract normalized API data.
     *
     * @param {Object} response API response.
     * @returns {Object} Normalized response data.
     */
    function normalizeResponse(response) {
        if (
            window.App.Core &&
            window.App.Core.Response &&
            typeof window.App.Core.Response
                .normalize === 'function'
        ) {
            return window.App.Core.Response
                .normalize(response);
        }

        return response || {};
    }

    /**
     * Extract API data payload.
     *
     * @param {Object} response Normalized API response.
     * @returns {Object|Array} API data.
     */
    function getResponseData(response) {
        const normalized =
            normalizeResponse(response);

        if (
            window.App.Core &&
            window.App.Core.Response &&
            typeof window.App.Core.Response
                .getData === 'function'
        ) {
            return (
                window.App.Core.Response
                    .getData(normalized) ||
                {}
            );
        }

        return normalized.data || {};
    }

    /**
     * Extract an API error message.
     *
     * @param {Object} response API error response.
     * @returns {string} Error message.
     */
    function getResponseErrorMessage(response) {
        if (
            window.App.Core &&
            window.App.Core.Response &&
            typeof window.App.Core.Response
                .getErrorMessage === 'function'
        ) {
            return window.App.Core.Response
                .getErrorMessage(response);
        }

        return 'Unable to check resource availability.';
    }

    /**
     * Show availability feedback.
     *
     * @param {string} status Availability status.
     * @param {string} message Feedback message.
     */
    function showAvailabilityFeedback(
        status,
        message
    ) {
        const feedback =
            getAvailabilityFeedback();

        if (!feedback) {
            return;
        }

        feedback.className =
            'alert';

        if (status === 'AVAILABLE') {
            feedback.classList.add(
                'alert-success'
            );
        } else if (
            status === 'BOOKED' ||
            status === 'RESOURCE_INACTIVE' ||
            status === 'TIME_SLOT_INACTIVE' ||
            status === 'POLICY_BLOCKED'
        ) {
            feedback.classList.add(
                'alert-warning'
            );
        } else {
            feedback.classList.add(
                'alert-danger'
            );
        }

        feedback.textContent =
            message;

        feedback.classList.remove(
            'd-none'
        );
    }

    /**
     * Show informational availability feedback.
     *
     * @param {string} message Feedback message.
     */
    function showAvailabilityInfo(message) {
        const feedback =
            getAvailabilityFeedback();

        if (!feedback) {
            return;
        }

        feedback.className =
            'alert alert-info';

        feedback.textContent =
            message;

        feedback.classList.remove(
            'd-none'
        );
    }

    /**
     * Hide availability feedback.
     */
    function hideAvailabilityFeedback() {
        const feedback =
            document.getElementById(
                'booking-availability-feedback'
            );

        if (!feedback) {
            return;
        }

        feedback.textContent = '';

        feedback.className =
            'alert d-none';
    }

    /**
     * Get the currently selected resource ID.
     *
     * @returns {number|null} Resource ID.
     */
    function getResourceId() {
        const input =
            getResourceInput();

        if (!input) {
            return null;
        }

        const value =
            input.value;

        if (
            value === null ||
            value === ''
        ) {
            return null;
        }

        try {
            return normalizeResourceId(
                value
            );
        } catch (error) {
            return null;
        }
    }

    /**
     * Mark the selected time slot as unavailable.
     *
     * @param {string} status Availability status.
     */
    function markSelectedSlotUnavailable(
        status
    ) {
        if (
            status !== 'BOOKED' &&
            status !== 'RESOURCE_INACTIVE' &&
            status !== 'TIME_SLOT_INACTIVE'
        ) {
            return;
        }

        const container =
            getTimeSlotContainer();

        if (!container) {
            return;
        }

        const selected =
            container.querySelector(
                '[data-booking-time-slot-id="' +
                state.timeSlotId +
                '"]'
            );

        if (!selected) {
            return;
        }

        selected.classList.remove(
            'active'
        );

        selected.classList.add(
            'disabled'
        );

        selected.setAttribute(
            'aria-pressed',
            'false'
        );

        selected.setAttribute(
            'aria-disabled',
            'true'
        );

        selected.disabled = true;

        state.timeSlotId = null;
    }

    /**
     * Check availability for the current selection.
     *
     * @returns {jqXHR|null} Availability request.
     */
    function checkAvailability() {
        const resourceId =
            getResourceId();

        const bookingDate =
            getBookingDate();

        const timeSlotId =
            getTimeSlotId();

        if (!resourceId) {
            state.availabilityStatus = null;

            if (timeSlotId) {
                showAvailabilityInfo(
                    'Select a resource to check availability.'
                );
            } else {
                hideAvailabilityFeedback();
            }

            return null;
        }

        if (
            !isValidDate(bookingDate) ||
            !timeSlotId
        ) {
            hideAvailabilityFeedback();

            return null;
        }

        if (
            !window.App.Pages.Bookings.Availability ||
            typeof window.App.Pages.Bookings.Availability
                .check !== 'function'
        ) {
            showAvailabilityFeedback(
                'ERROR',
                'Availability service is unavailable.'
            );

            return null;
        }

        const requestId =
            ++state.availabilityRequestId;

        state.availabilityLoading = true;
        state.availabilityStatus = null;

        showAvailabilityInfo(
            'Checking resource availability...'
        );

        const request =
            window.App.Pages.Bookings.Availability.check(
                resourceId,
                timeSlotId,
                bookingDate
            );

        request.done(
            function (response) {
                if (
                    requestId !==
                    state.availabilityRequestId
                ) {
                    return;
                }

                state.availabilityLoading =
                    false;

                const data =
                    getResponseData(
                        response
                    );

                const status =
                    data.status || 'ERROR';

                const available =
                    data.available === true;

                state.availabilityStatus =
                    status;

                const message =
                    available
                        ? (
                            response &&
                            response.message
                        ) ||
                        'Resource is available.'
                        : (
                            response &&
                            response.message
                        ) ||
                        'Resource is not available.';

                showAvailabilityFeedback(
                    status,
                    message
                );

                if (!available) {
                    markSelectedSlotUnavailable(
                        status
                    );
                }
            }
        );

        request.fail(
            function (xhr) {
                if (
                    requestId !==
                    state.availabilityRequestId
                ) {
                    return;
                }

                state.availabilityLoading =
                    false;

                state.availabilityStatus =
                    'ERROR';

                let response =
                    xhr &&
                    xhr.responseJSON
                        ? xhr.responseJSON
                        : xhr;

                const message =
                    getResponseErrorMessage(
                        response
                    ) ||
                    'Unable to check resource availability.';

                showAvailabilityFeedback(
                    'ERROR',
                    message
                );
            }
        );

        return request;
    }

    /**
     * Load active time slots for the selected date.
     *
     * @returns {jqXHR|null} Time-slot request.
     */
    function loadTimeSlots() {
        const date =
            getBookingDate();

        if (!isValidDate(date)) {
            state.timeSlots = [];
            state.timeSlotId = null;
            renderTimeSlotMessage(
                'Select a valid booking date.'
            );

            return null;
        }

        if (
            !window.App.Pages.TimeSlots ||
            !window.App.Pages.TimeSlots.Api ||
            typeof window.App.Pages.TimeSlots.Api
                .list !== 'function'
        ) {
            renderTimeSlotMessage(
                'Time-slot service is unavailable.'
            );

            return null;
        }

        state.loading = true;
        state.timeSlotId = null;
        state.timeSlots = [];

        resetAvailability();
        renderTimeSlotLoading();

        const request =
            window.App.Pages.TimeSlots.Api.list(
                {
                    slot_date: date,
                    is_active: 1
                }
            );

        request.done(
            function (response) {
                const normalized =
                    normalizeResponse(
                        response
                    );

                const data =
                    getResponseData(
                        normalized
                    );

                let timeSlots = [];

                if (
                    data &&
                    Array.isArray(
                        data.items
                    )
                ) {
                    timeSlots =
                        data.items;
                } else if (
                    data &&
                    Array.isArray(
                        data.data
                    )
                ) {
                    timeSlots =
                        data.data;
                } else if (
                    Array.isArray(data)
                ) {
                    timeSlots =
                        data;
                }

                state.timeSlots =
                    timeSlots.filter(
                        function (timeSlot) {
                            return (
                                timeSlot &&
                                timeSlot.is_active !==
                                    false &&
                                (
                                    !timeSlot.slot_date ||
                                    timeSlot.slot_date ===
                                        date
                                )
                            );
                        }
                    );

                state.loading = false;

                renderTimeSlots(
                    state.timeSlots
                );
            }
        );

        request.fail(
            function () {
                state.loading = false;
                state.timeSlots = [];
                state.timeSlotId = null;

                renderTimeSlotMessage(
                    'Unable to load time slots.'
                );
            }
        );

        return request;
    }

    /**
     * Handle booking-date changes.
     */
    function handleDateChange() {
        const input =
            getDateInput();

        if (!input) {
            return;
        }

        setBookingDate(
            input.value
        );

        if (
            !isValidDate(
                state.bookingDate
            )
        ) {
            renderTimeSlotMessage(
                'Select a valid booking date.'
            );

            return;
        }

        loadTimeSlots();
    }

    /**
     * Handle resource changes.
     */
    function handleResourceChange() {
        resetAvailability();

        if (
            getTimeSlotId() &&
            getBookingDate()
        ) {
            checkAvailability();
        }
    }

    /**
     * Handle time-slot selection.
     *
     * @param {number|string} id Time-slot ID.
     */
    function handleTimeSlotSelection(id) {
        const container =
            getTimeSlotContainer();

        if (!container) {
            return;
        }

        try {
            setTimeSlotId(id);
        } catch (error) {
            return;
        }

        const buttons =
            container.querySelectorAll(
                '[data-booking-time-slot-id]'
            );

        buttons.forEach(
            function (button) {
                const buttonId =
                    Number(
                        button.dataset
                            .bookingTimeSlotId
                    );

                const selected =
                    buttonId ===
                    state.timeSlotId;

                button.classList.toggle(
                    'active',
                    selected
                );

                button.setAttribute(
                    'aria-pressed',
                    selected
                        ? 'true'
                        : 'false'
                );
            }
        );

        checkAvailability();
    }

    /**
     * Bind booking-page events.
     */
    function bindEvents() {
        const dateInput =
            getDateInput();

        const resourceInput =
            getResourceInput();

        const timeSlotContainer =
            getTimeSlotContainer();

        if (dateInput) {
            dateInput.addEventListener(
                'change',
                handleDateChange
            );
        }

        if (resourceInput) {
            resourceInput.addEventListener(
                'change',
                handleResourceChange
            );
        }

        if (timeSlotContainer) {
            timeSlotContainer.addEventListener(
                'click',
                function (event) {
                    const button =
                        event.target.closest(
                            '[data-booking-time-slot-id]'
                        );

                    if (
                        !button ||
                        button.disabled
                    ) {
                        return;
                    }

                    handleTimeSlotSelection(
                        button.dataset
                            .bookingTimeSlotId
                    );
                }
            );
        }
    }

    /**
     * Initialize the booking availability flow.
     */
    function init() {
        const page =
            getPageElement();

        if (!page) {
            return;
        }

        const dateInput =
            getDateInput();

        if (!dateInput) {
            return;
        }

        setBookingDate(
            dateInput.value
        );

        bindEvents();

        if (
            isValidDate(
                state.bookingDate
            )
        ) {
            loadTimeSlots();
        }
    }

    const Page = {
        init: init,
        getBookingDate: getBookingDate,
        setBookingDate: setBookingDate,
        isValidDate: isValidDate,
        getTimeSlotId: getTimeSlotId,
        setTimeSlotId: setTimeSlotId,
        loadTimeSlots: loadTimeSlots,
        checkAvailability: checkAvailability
    };

    window.App.Pages.Bookings.Page =
        Page;
})(window);