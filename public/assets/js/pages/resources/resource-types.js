'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources = window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourceTypes = {
    API_BASE: '/api/resource-types',

    /**
     * Resolve the resource type API base URL.
     *
     * @return {string} API base URL.
     */
    getApiBase: function () {
        var page =
            document.getElementById('resourceTypesPage');

        if (
            page &&
            page.dataset &&
            typeof page.dataset.apiUrl === 'string' &&
            page.dataset.apiUrl.trim() !== ''
        ) {
            return page.dataset.apiUrl.replace(/\/+$/, '');
        }

        return this.API_BASE;
    },

    /**
     * List resource types.
     *
     * @param {Object} params Query parameters.
     * @return {jqXHR} AJAX request.
     */
    list: function (params) {
        var cleanedParams =
            this.cleanParams(params || {});

        return this.request(
            'GET',
            this.getApiBase(),
            {
                data: cleanedParams
            }
        );
    },

    /**
     * Get a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @return {jqXHR} AJAX request.
     */
    find: function (id) {
        return this.request(
            'GET',
            this.buildUrl(id)
        );
    },

    /**
     * Create a resource type.
     *
     * @param {Object} data Resource type data.
     * @return {jqXHR} AJAX request.
     */
    create: function (data) {
        return this.request(
            'POST',
            this.getApiBase(),
            {
                data: data
            }
        );
    },

    /**
     * Update a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @param {Object} data Resource type data.
     * @return {jqXHR} AJAX request.
     */
    update: function (id, data) {
        return this.request(
            'PUT',
            this.buildUrl(id),
            {
                data: data
            }
        );
    },

    /**
     * Activate a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @return {jqXHR} AJAX request.
     */
    activate: function (id) {
        return this.request(
            'PATCH',
            this.buildActionUrl(id, 'activate')
        );
    },

    /**
     * Deactivate a resource type.
     *
     * @param {number|string} id Resource type ID.
     * @return {jqXHR} AJAX request.
     */
    deactivate: function (id) {
        return this.request(
            'PATCH',
            this.buildActionUrl(id, 'deactivate')
        );
    },

    /**
     * Execute an AJAX request.
     *
     * @param {string} method HTTP method.
     * @param {string} url Request URL.
     * @param {Object} options AJAX options.
     * @return {jqXHR} AJAX request.
     */
    request: function (method, url, options) {
        options = options || {};
        options.method = method;
        options.url = url;

        return window.App.Core.Ajax.request(options);
    },

    /**
     * Handle a resource type response.
     *
     * @param {jqXHR} jqXHR AJAX response.
     * @param {Object} handlers Response handlers.
     */
    handle: function (jqXHR, handlers) {
        return window.App.Core.Response.handle(
            jqXHR,
            handlers || {}
        );
    },

    /**
     * Build a resource type URL.
     *
     * @param {number|string} id Resource type ID.
     * @return {string} Resource type URL.
     */
    buildUrl: function (id) {
        if (!this.isValidId(id)) {
            throw new Error(
                'Resource type ID must be a positive integer.'
            );
        }

        return (
            this.getApiBase() +
            '/' +
            encodeURIComponent(id)
        );
    },

    /**
     * Build a resource type action URL.
     *
     * @param {number|string} id Resource type ID.
     * @param {string} action Resource type action.
     * @return {string} Action URL.
     */
    buildActionUrl: function (id, action) {
        if (!this.isValidId(id)) {
            throw new Error(
                'Resource type ID must be a positive integer.'
            );
        }

        if (
            typeof action !== 'string' ||
            action.trim() === ''
        ) {
            throw new Error(
                'Resource type action is required.'
            );
        }

        return (
            this.buildUrl(id) +
            '/' +
            encodeURIComponent(action)
        );
    },

    /**
     * Validate a resource type ID.
     *
     * @param {number|string} id Resource type ID.
     * @return {boolean} True when valid.
     */
    isValidId: function (id) {
        if (typeof id === 'number') {
            return (
                Number.isInteger(id) &&
                id > 0
            );
        }

        if (
            typeof id === 'string' &&
            /^\d+$/.test(id)
        ) {
            return Number(id) > 0;
        }

        return false;
    },

    /**
     * Remove invalid or empty query parameters.
     *
     * Boolean filters are included only when they are
     * actual boolean values.
     *
     * @param {Object} params Query parameters.
     * @return {Object} Clean query parameters.
     */
    cleanParams: function (params) {
        var cleaned = {};

        Object.keys(params).forEach(function (key) {
            var value = params[key];

            if (
                value === undefined ||
                value === null ||
                value === ''
            ) {
                return;
            }

            if (
                key === 'is_active' ||
                key === 'requires_approval'
            ) {
                if (typeof value !== 'boolean') {
                    return;
                }
            }

            cleaned[key] = value;
        });

        return cleaned;
    }
};