'use strict';

/**
 * Campus Service Booking System
 *
 * Time slot API client.
 *
 * Responsibilities:
 * - Provide time slot API endpoints.
 * - Normalize time values before submission.
 * - Delegate HTTP requests to App.Core.Ajax.
 * - Keep response interpretation outside the API client.
 */

(function (window) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.TimeSlots =
        window.App.Pages.TimeSlots || {};

    const TimeSlots = {};

    /**
     * Get the configured API base URL.
     *
     * @returns {string} Time slot API base URL.
     */
    function getApiBase() {
        const page =
            document.getElementById(
                'timeSlotsPage'
            );

        if (!page) {
            throw new Error(
                'Time slot page element was not found.'
            );
        }

        const url =
            page.dataset.apiUrl || '';

        if (!url) {
            throw new Error(
                'Time slot API URL is not configured.'
            );
        }

        return url.replace(/\/+$/, '');
    }

    /**
     * Validate a time slot ID.
     *
     * @param {number|string} id Time slot ID.
     * @returns {number} Validated time slot ID.
     */
    function normalizeId(id) {
        const normalized =
            Number(id);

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
     * Normalize a time value to HH:MM:SS.
     *
     * @param {string} value Time value.
     * @returns {string} Normalized time value.
     */
    function normalizeTime(value) {
        if (
            typeof value !== 'string' ||
            value === ''
        ) {
            return value;
        }

        return /^\d{2}:\d{2}$/.test(value)
            ? `${value}:00`
            : value;
    }

    /**
     * Normalize time slot data before submission.
     *
     * @param {Object} data Time slot data.
     * @returns {Object} Normalized time slot data.
     */
    function normalizeData(data = {}) {
        return {
            ...data,
            start_time: normalizeTime(
                data.start_time
            ),
            end_time: normalizeTime(
                data.end_time
            ),
        };
    }

    /**
     * List time slots.
     *
     * @param {Object} params Query parameters.
     * @returns {jqXHR} AJAX request.
     */
    function list(params = {}) {
        return window.App.Core.Ajax.get(
            getApiBase(),
            params
        );
    }

    /**
     * Find a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @returns {jqXHR} AJAX request.
     */
    function find(id) {
        return window.App.Core.Ajax.get(
            `${getApiBase()}/${normalizeId(id)}`
        );
    }

    /**
     * Create a time slot.
     *
     * @param {Object} data Time slot data.
     * @returns {jqXHR} AJAX request.
     */
    function create(data = {}) {
        return window.App.Core.Ajax.post(
            getApiBase(),
            normalizeData(data)
        );
    }

    /**
     * Update a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @param {Object} data Time slot data.
     * @returns {jqXHR} AJAX request.
     */
    function update(id, data = {}) {
        return window.App.Core.Ajax.put(
            `${getApiBase()}/${normalizeId(id)}`,
            normalizeData(data)
        );
    }

    /**
     * Delete a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @returns {jqXHR} AJAX request.
     */
    function remove(id) {
        return window.App.Core.Ajax.delete(
            `${getApiBase()}/${normalizeId(id)}`
        );
    }

    /**
     * Activate a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @returns {jqXHR} AJAX request.
     */
    function activate(id) {
        return window.App.Core.Ajax.patch(
            `${getApiBase()}/${normalizeId(id)}/activate`
        );
    }

    /**
     * Deactivate a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @returns {jqXHR} AJAX request.
     */
    function deactivate(id) {
        return window.App.Core.Ajax.patch(
            `${getApiBase()}/${normalizeId(id)}/deactivate`
        );
    }

    TimeSlots.getApiBase = getApiBase;
    TimeSlots.list = list;
    TimeSlots.find = find;
    TimeSlots.create = create;
    TimeSlots.update = update;
    TimeSlots.remove = remove;
    TimeSlots.activate = activate;
    TimeSlots.deactivate = deactivate;

    window.App.Pages.TimeSlots.Api =
        TimeSlots;
})(window);