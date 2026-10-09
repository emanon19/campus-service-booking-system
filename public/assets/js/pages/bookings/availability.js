'use strict';

/**
 * Campus Service Booking System
 *
 * Availability API client.
 *
 * Responsibilities:
 * - Provide the availability check endpoint.
 * - Build availability query parameters.
 * - Delegate HTTP requests to App.Core.Ajax.
 * - Keep response interpretation outside the API client.
 */

(function (window) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Bookings =
        window.App.Pages.Bookings || {};

    const Availability = {};

    /**
     * Get the configured availability API base URL.
     *
     * @returns {string} Availability API base URL.
     */
    function getApiBase() {
        const page =
            document.getElementById(
                'bookingsPage'
            );

        if (!page) {
            throw new Error(
                'Booking page element was not found.'
            );
        }

        const url =
            page.dataset.availabilityApiUrl ||
            '/api/availability';

        return url.replace(/\/+$/, '');
    }

    /**
     * Normalize an ID.
     *
     * @param {number|string} id Resource or time slot ID.
     * @param {string} label ID label.
     * @returns {number} Validated positive integer ID.
     */
    function normalizeId(id, label) {
        const normalized =
            Number(id);

        if (
            !Number.isInteger(normalized) ||
            normalized <= 0
        ) {
            throw new Error(
                `${label} must be a positive integer.`
            );
        }

        return normalized;
    }

    /**
     * Validate a booking date.
     *
     * @param {string} bookingDate Booking date.
     * @returns {string} Validated booking date.
     */
    function normalizeDate(bookingDate) {
        if (
            typeof bookingDate !== 'string' ||
            !/^\d{4}-\d{2}-\d{2}$/.test(
                bookingDate
            )
        ) {
            throw new Error(
                'Booking date must use the YYYY-MM-DD format.'
            );
        }

        return bookingDate;
    }

    /**
     * Check resource availability for a date and time slot.
     *
     * @param {number|string} resourceId Resource ID.
     * @param {number|string} timeSlotId Time slot ID.
     * @param {string} bookingDate Booking date.
     * @returns {jqXHR} AJAX request.
     */
    function check(
        resourceId,
        timeSlotId,
        bookingDate
    ) {
        const params = {
            resource_id:
                normalizeId(
                    resourceId,
                    'Resource ID'
                ),
            time_slot_id:
                normalizeId(
                    timeSlotId,
                    'Time slot ID'
                ),
            booking_date:
                normalizeDate(
                    bookingDate
                )
        };

        return window.App.Core.Ajax.get(
            getApiBase(),
            params
        );
    }

    Availability.getApiBase =
        getApiBase;

    Availability.check =
        check;

    window.App.Pages.Bookings.Availability =
        Availability;
})(window);