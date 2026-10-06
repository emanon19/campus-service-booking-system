'use strict';

/**
 * Campus Service Booking System
 *
 * Resource Type AJAX module.
 *
 * Responsibilities:
 * - Communicate with the Resource Type API.
 * - Keep API endpoint definitions in one place.
 * - Delegate response interpretation to App.Core.Response.
 * - Provide feature-specific AJAX operations.
 *
 * DOM/UI behavior belongs to the Resource Type page module.
 */

(function (window) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Resources =
        window.App.Pages.Resources || {};

    const API_BASE =
        '/api/resource-types';

    function get(
        data = {},
        options = {}
    ) {
        return window.App.Core.Ajax.get(
            API_BASE,
            data,
            options
        );
    }

    /**
     * Get a resource type by ID.
     *
     * @param {number|string} id Resource type ID.
     * @param {Object} options AJAX options.
     * @returns {jqXHR} AJAX request.
     */
    function find(
        id,
        options = {}
    ) {
        return window.App.Core.Ajax.get(
            buildUrl(id),
            {},
            options
        );
    }

    /**
     * Create a resource type.
     *
     * @param {Object} data Resource type input data.
     * @param {Object} options AJAX options.
     * @returns {jqXHR} AJAX request.
     */
    function create(
        data = {},
        options = {}
    ) {
        return window.App.Core.Ajax.post(
            API_BASE,
            data,
            options
        );
    }

    /**
     * Update a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @param {Object} data Resource type input data.
     * @param {Object} options AJAX options.
     * @returns {jqXHR} AJAX request.
     */
    function update(
        id,
        data = {},
        options = {}
    ) {
        return window.App.Core.Ajax.put(
            buildUrl(id),
            data,
            options
        );
    }

    /**
     * Activate a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @param {Object} options AJAX options.
     * @returns {jqXHR} AJAX request.
     */
    function activate(
        id,
        options = {}
    ) {
        return window.App.Core.Ajax.patch(
            buildActionUrl(id, 'activate'),
            {},
            options
        );
    }

    /**
     * Deactivate a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @param {Object} options AJAX options.
     * @returns {jqXHR} AJAX request.
     */
    function deactivate(
        id,
        options = {}
    ) {
        return window.App.Core.Ajax.patch(
            buildActionUrl(id, 'deactivate'),
            {},
            options
        );
    }

    /**
     * Handle a Resource Type API request using the shared
     * response contract.
     *
     * @param {jqXHR} jqXHR AJAX request.
     * @param {Object} handlers Response handlers.
     * @returns {jqXHR} AJAX request.
     */
    function handle(
        jqXHR,
        handlers = {}
    ) {
        return window.App.Core.Response.handle(
            jqXHR,
            handlers
        );
    }

    /**
     * Check whether a resource type ID is valid.
     *
     * @param {number|string} id Resource type ID.
     * @returns {boolean} True when the ID is valid.
     */
    function isValidId(id) {
        if (
            typeof id === 'number'
        ) {
            return (
                Number.isInteger(id) &&
                id > 0
            );
        }

        if (
            typeof id === 'string'
        ) {
            return /^\d+$/.test(id) &&
                Number(id) > 0;
        }

        return false;
    }

    /**
     * Build a resource type URL.
     *
     * @param {number|string} id Resource type ID.
     * @returns {string} Resource type URL.
     */
    function buildUrl(id) {
        if (!isValidId(id)) {
            throw new TypeError(
                'Resource type ID must be a positive integer.'
            );
        }

        return (
            API_BASE +
            '/' +
            encodeURIComponent(String(id))
        );
    }

    /**
     * Build a resource type action URL.
     *
     * @param {number|string} id Resource type ID.
     * @param {string} action Resource type action.
     * @returns {string} Resource type action URL.
     */
    function buildActionUrl(
        id,
        action
    ) {
        if (
            typeof action !== 'string' ||
            action === ''
        ) {
            throw new TypeError(
                'Resource type action is required.'
            );
        }

        return (
            buildUrl(id) +
            '/' +
            encodeURIComponent(action)
        );
    }

    window.App.Pages.Resources.ResourceTypes = {
        API_BASE,

        list: get,
        find,
        create,
        update,
        activate,
        deactivate,

        handle,

        isValidId
    };
})(window);