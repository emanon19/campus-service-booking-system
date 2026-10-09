'use strict';

/**
 * Campus Service Booking System
 *
 * Booking page date-selection flow.
 *
 * Responsibilities:
 * - Initialize booking date state.
 * - Validate the selected booking date.
 * - Handle booking date changes.
 * - Expose the selected date to later booking flows.
 *
 * Slot selection and booking submission belong to later tasks.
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
        bookingDate: ''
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

            return false;
        }

        state.bookingDate = date;

        return true;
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

            return;
        }

        getDateInput()
            .removeClass('is-invalid');
    }

    /**
     * Bind booking date events.
     *
     * @returns {void}
     */
    function bindEvents() {
        getDateInput()
            .on(
                'change',
                handleDateChange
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
    }

    Page.init = init;
    Page.getBookingDate =
        getBookingDate;
    Page.setBookingDate =
        setBookingDate;
    Page.isValidDate =
        isValidDate;

    window.App.Pages.Bookings.Page =
        Page;

    $(init);

})(window, window.jQuery);