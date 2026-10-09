'use strict';

/**
 * Campus Service Booking System
 *
 * Booking page date and time-slot selection flow.
 *
 * Responsibilities:
 * - Initialize booking selection state.
 * - Validate the selected booking date.
 * - Load active time slots for the selected date.
 * - Render selectable time slots.
 * - Handle time-slot selection.
 *
 * Availability checking and booking submission belong to later tasks.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking booking page requires jQuery.'
        );
    }

    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Bookings =
        window.App.Pages.Bookings || {};

    const Page = {};

    const state = {
        bookingDate: '',
        timeSlotId: null,
        timeSlots: [],
        loading: false
    };

    /**
     * Get the booking page element.
     *
     * @returns {HTMLElement} Booking page element.
     */
    function getPageElement() {
        const element =
            document.getElementById(
                'bookingsPage'
            );

        if (!element) {
            throw new Error(
                'Booking page element was not found.'
            );
        }

        return element;
    }

    /**
     * Get the booking date input.
     *
     * @returns {JQuery} Booking date input.
     */
    function getDateInput() {
        return $('#booking-date');
    }

    /**
     * Get the time-slot container.
     *
     * @returns {JQuery} Time-slot container.
     */
    function getTimeSlotContainer() {
        return $('#booking-time-slots');
    }

    /**
     * Validate a booking date.
     *
     * @param {string} value Booking date.
     * @returns {boolean} True when the date is valid.
     */
    function isValidDate(value) {
        if (
            typeof value !== 'string' ||
            !/^\d{4}-\d{2}-\d{2}$/.test(value)
        ) {
            return false;
        }

        const date =
            new Date(`${value}T00:00:00`);

        if (
            Number.isNaN(
                date.getTime()
            )
        ) {
            return false;
        }

        return (
            date.getFullYear() ===
                Number(value.slice(0, 4)) &&
            date.getMonth() + 1 ===
                Number(value.slice(5, 7)) &&
            date.getDate() ===
                Number(value.slice(8, 10))
        );
    }

    /**
     * Normalize a time-slot ID.
     *
     * @param {number|string} id Time slot ID.
     * @returns {number|null} Normalized ID or null.
     */
    function normalizeTimeSlotId(id) {
        const normalized =
            Number(id);

        if (
            !Number.isInteger(normalized) ||
            normalized <= 0
        ) {
            return null;
        }

        return normalized;
    }

    /**
     * Escape HTML before inserting dynamic values.
     *
     * @param {*} value Value to escape.
     * @returns {string} Escaped HTML.
     */
    function escapeHtml(value) {
        return $('<div>')
            .text(
                value === null ||
                value === undefined
                    ? ''
                    : String(value)
            )
            .html();
    }

    /**
     * Read the selected booking date.
     *
     * @returns {string} Selected booking date.
     */
    function getBookingDate() {
        return state.bookingDate;
    }

    /**
     * Set the selected booking date.
     *
     * @param {string} value Booking date.
     * @returns {boolean} True when the date was accepted.
     */
    function setBookingDate(value) {
        const date =
            typeof value === 'string'
                ? value.trim()
                : '';

        if (!isValidDate(date)) {
            state.bookingDate = '';
            state.timeSlotId = null;
            state.timeSlots = [];

            return false;
        }

        state.bookingDate = date;
        state.timeSlotId = null;
        state.timeSlots = [];

        return true;
    }

    /**
     * Get the selected time slot ID.
     *
     * @returns {number|null} Selected time slot ID.
     */
    function getTimeSlotId() {
        return state.timeSlotId;
    }

    /**
     * Set the selected time slot ID.
     *
     * @param {number|string} id Time slot ID.
     * @returns {boolean} True when the ID was accepted.
     */
    function setTimeSlotId(id) {
        const normalized =
            normalizeTimeSlotId(id);

        if (normalized === null) {
            state.timeSlotId = null;

            return false;
        }

        const exists =
            state.timeSlots.some(
                function (timeSlot) {
                    return (
                        Number(timeSlot.id) ===
                        normalized
                    );
                }
            );

        if (!exists) {
            state.timeSlotId = null;

            return false;
        }

        state.timeSlotId = normalized;

        return true;
    }

    /**
     * Render a time slot.
     *
     * @param {Object} timeSlot Time slot data.
     * @returns {string} Time-slot HTML.
     */
    function renderTimeSlot(timeSlot) {
        const id =
            Number(timeSlot.id);

        const start =
            String(
                timeSlot.start_time || ''
            ).slice(0, 5);

        const end =
            String(
                timeSlot.end_time || ''
            ).slice(0, 5);

        const peakLabel =
            Boolean(timeSlot.is_peak)
                ? 'Peak'
                : 'Off-peak';

        return `
            <button
                type="button"
                class="btn btn-outline-primary"
                data-booking-time-slot-id="${id}"
            >
                ${escapeHtml(start)}
                -
                ${escapeHtml(end)}
                <span class="ms-1 text-muted">
                    ${escapeHtml(peakLabel)}
                </span>
            </button>
        `;
    }

    /**
     * Render available active time slots.
     *
     * @param {Array<Object>} timeSlots Time slots.
     * @returns {void}
     */
    function renderTimeSlots(timeSlots) {
        const $container =
            getTimeSlotContainer();

        if (!$container.length) {
            return;
        }

        if (!timeSlots.length) {
            $container.html(`
                <div class="text-muted py-3">
                    No active time slots are available
                    for this date.
                </div>
            `);

            return;
        }

        $container.html(
            timeSlots
                .map(renderTimeSlot)
                .join('')
        );
    }

    /**
     * Render the loading state for time slots.
     *
     * @returns {void}
     */
    function renderTimeSlotLoading() {
        const $container =
            getTimeSlotContainer();

        if (!$container.length) {
            return;
        }

        $container.html(`
            <div class="text-muted py-3">
                Loading time slots...
            </div>
        `);
    }

    /**
     * Render a time-slot loading/error message.
     *
     * @param {string} message Message to display.
     * @returns {void}
     */
    function renderTimeSlotMessage(message) {
        const $container =
            getTimeSlotContainer();

        if (!$container.length) {
            return;
        }

        $container.html(`
            <div class="text-muted py-3">
                ${escapeHtml(message)}
            </div>
        `);
    }

    /**
     * Load active time slots for the selected date.
     *
     * @returns {void}
     */
    function loadTimeSlots() {
        const date =
            getBookingDate();

        if (!isValidDate(date)) {
            state.timeSlots = [];
            state.timeSlotId = null;
            renderTimeSlotMessage(
                'Select a valid booking date first.'
            );

            return;
        }

        if (
            !window.App.Pages.TimeSlots ||
            !window.App.Pages.TimeSlots.Api
        ) {
            throw new Error(
                'Time slot API client is not available.'
            );
        }

        state.loading = true;
        state.timeSlotId = null;

        renderTimeSlotLoading();

        window.App.Pages.TimeSlots.Api
            .list({
                slot_date: date,
                is_active: 1
            })
            .done(function (
                payload,
                textStatus,
                xhr
            ) {
                const response =
                    window.App.Core.Response.normalize(
                        payload,
                        xhr?.status || 200
                    );

                if (!response.success) {
                    state.timeSlots = [];
                    renderTimeSlotMessage(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );

                    return;
                }

                const data =
                    window.App.Core.Response
                        .getData(response);

                let timeSlots = [];

                if (Array.isArray(data)) {
                    timeSlots = data;
                } else if (
                    data &&
                    typeof data === 'object'
                ) {
                    if (Array.isArray(data.items)) {
                        timeSlots = data.items;
                    } else if (
                        Array.isArray(data.data)
                    ) {
                        timeSlots = data.data;
                    }
                }

                state.timeSlots =
                    timeSlots.filter(
                        function (timeSlot) {
                            return (
                                Boolean(
                                    timeSlot.is_active
                                ) &&
                                String(
                                    timeSlot.slot_date ||
                                    ''
                                ) === date
                            );
                        }
                    );

                renderTimeSlots(
                    state.timeSlots
                );
            })
            .fail(function (
                xhr,
                textStatus,
                errorThrown
            ) {
                state.timeSlots = [];
                state.timeSlotId = null;

                const response =
                    xhr?.responseJSON
                        ? window.App.Core.Response.normalize(
                            xhr.responseJSON,
                            xhr.status || 0
                        )
                        : window.App.Core.Response
                            .normalizeNetworkError(
                                xhr,
                                textStatus,
                                errorThrown
                            );

                renderTimeSlotMessage(
                    window.App.Core.Response
                        .getErrorMessage(
                            response
                        )
                );
            })
            .always(function () {
                state.loading = false;
            });
    }

    /**
     * Handle a booking date change.
     *
     * @returns {void}
     */
    function handleDateChange() {
        const value =
            String(
                getDateInput().val() || ''
            ).trim();

        const valid =
            setBookingDate(value);

        if (!valid) {
            getDateInput()
                .addClass('is-invalid');

            renderTimeSlotMessage(
                'Select a valid booking date first.'
            );

            return;
        }

        getDateInput()
            .removeClass('is-invalid');

        loadTimeSlots();
    }

    /**
     * Handle time-slot selection.
     *
     * @param {number|string} id Time slot ID.
     * @returns {void}
     */
    function handleTimeSlotSelection(id) {
        if (
            !setTimeSlotId(id)
        ) {
            return;
        }

        $('[data-booking-time-slot-id]')
            .removeClass('active')
            .attr(
                'aria-pressed',
                'false'
            );

        $(
            `[data-booking-time-slot-id="${state.timeSlotId}"]`
        )
            .addClass('active')
            .attr(
                'aria-pressed',
                'true'
            );
    }

    /**
     * Bind booking selection events.
     *
     * @returns {void}
     */
    function bindEvents() {
        getDateInput()
            .on(
                'change',
                handleDateChange
            );

        $(document)
            .on(
                'click',
                '[data-booking-time-slot-id]',
                function () {
                    handleTimeSlotSelection(
                        $(this).data(
                            'booking-time-slot-id'
                        )
                    );
                }
            );
    }

    /**
     * Initialize the booking page.
     *
     * @returns {void}
     */
    function init() {
        if (
            !document.getElementById(
                'bookingsPage'
            )
        ) {
            return;
        }

        const dateInput =
            getDateInput();

        if (!dateInput.length) {
            throw new Error(
                'Booking date input was not found.'
            );
        }

        state.bookingDate =
            String(
                dateInput.val() || ''
            ).trim();

        if (
            state.bookingDate &&
            !isValidDate(
                state.bookingDate
            )
        ) {
            state.bookingDate = '';
        }

        bindEvents();

        if (state.bookingDate) {
            loadTimeSlots();
        }
    }

    Page.init = init;

    Page.getBookingDate =
        getBookingDate;

    Page.setBookingDate =
        setBookingDate;

    Page.isValidDate =
        isValidDate;

    Page.getTimeSlotId =
        getTimeSlotId;

    Page.setTimeSlotId =
        setTimeSlotId;

    Page.loadTimeSlots =
        loadTimeSlots;

    window.App.Pages.Bookings.Page =
        Page;

    $(init);

})(window, window.jQuery);