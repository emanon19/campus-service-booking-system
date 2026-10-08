'use strict';

/**
 * Campus Service Booking System
 *
 * Application AJAX helper.
 *
 * Responsibilities:
 * - Configure HTTP requests.
 * - Serialize request data.
 * - Configure JSON communication.
 * - Attach CSRF headers to state-changing requests.
 * - Return jQuery jqXHR objects.
 *
 * Response interpretation belongs to response.js.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking AJAX helper requires jQuery to be loaded.'
        );
    }

    window.App = window.App || {};
    window.App.Core = window.App.Core || {};

    const DEFAULT_TIMEOUT = 30000;

    const SAFE_METHODS = [
        'GET',
        'HEAD',
        'OPTIONS'
    ];

    /**
     * Determine whether an HTTP method is safe.
     *
     * @param {string} method HTTP method.
     * @returns {boolean} True when CSRF validation is not required.
     */
    function isSafeMethod(method) {
        return SAFE_METHODS.includes(
            String(method).toUpperCase()
        );
    }

    /**
     * Build request headers.
     *
     * @param {string} method HTTP method.
     * @param {Object} headers Additional request headers.
     * @returns {Object} Request headers.
     */
    function buildHeaders(
        method,
        headers = {}
    ) {
        const csrfHeaders =
            !isSafeMethod(method) &&
            window.App.Core.Csrf
                ? window.App.Core.Csrf.getHeader()
                : {};

        return {
            Accept: 'application/json',
            ...csrfHeaders,
            ...headers
        };
    }

    /**
     * Normalize AJAX request options.
     *
     * @param {Object} options Raw AJAX options.
     * @returns {Object} Normalized AJAX options.
     */
    function normalizeOptions(options = {}) {
        const method = String(
            options.method ||
            options.type ||
            'GET'
        ).toUpperCase();

        return {
            url: options.url || '',
            method,
            headers: buildHeaders(
                method,
                options.headers || {}
            ),
            timeout:
                options.timeout ??
                DEFAULT_TIMEOUT,
            dataType:
                options.dataType ||
                'json',
            processData:
                options.processData ??
                true,
            contentType:
                options.contentType,
            data: options.data,
            cache:
                options.cache ??
                false
        };
    }

    /**
     * Prepare request data for jQuery.
     *
     * @param {Object} config Normalized AJAX configuration.
     * @returns {Object} Prepared AJAX configuration.
     */
    function prepareData(config) {
        if (
            config.data === undefined ||
            config.data === null
        ) {
            return config;
        }

        if (
            config.method === 'GET' ||
            config.method === 'HEAD'
        ) {
            config.processData = true;
            config.contentType = undefined;

            return config;
        }

        if (config.data instanceof FormData) {
            config.processData = false;
            config.contentType = false;

            return config;
        }

        if (typeof config.data === 'string') {
            return config;
        }

        config.data = JSON.stringify(
            config.data
        );

        config.processData = false;

        if (
            config.contentType === undefined
        ) {
            config.contentType =
                'application/json; charset=UTF-8';
        }

        return config;
    }

    /**
     * Send an AJAX request.
     *
     * @param {Object} options AJAX request options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function request(options = {}) {
        let config =
            normalizeOptions(options);

        if (!config.url) {
            throw new Error(
                'App.Core.Ajax.request requires a URL.'
            );
        }

        config = prepareData(config);

        return $.ajax(config);
    }

    /**
     * Send a GET request.
     *
     * @param {string} url Request URL.
     * @param {Object} data Query parameters.
     * @param {Object} options Additional AJAX options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function get(
        url,
        data = {},
        options = {}
    ) {
        return request({
            ...options,
            url,
            method: 'GET',
            data
        });
    }

    /**
     * Send a POST request.
     *
     * @param {string} url Request URL.
     * @param {Object} data Request payload.
     * @param {Object} options Additional AJAX options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function post(
        url,
        data = {},
        options = {}
    ) {
        return request({
            ...options,
            url,
            method: 'POST',
            data
        });
    }

    /**
     * Send a PUT request.
     *
     * @param {string} url Request URL.
     * @param {Object} data Request payload.
     * @param {Object} options Additional AJAX options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function put(
        url,
        data = {},
        options = {}
    ) {
        return request({
            ...options,
            url,
            method: 'PUT',
            data
        });
    }

    /**
     * Send a PATCH request.
     *
     * @param {string} url Request URL.
     * @param {Object} data Request payload.
     * @param {Object} options Additional AJAX options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function patch(
        url,
        data = {},
        options = {}
    ) {
        return request({
            ...options,
            url,
            method: 'PATCH',
            data
        });
    }

    /**
     * Send a DELETE request.
     *
     * @param {string} url Request URL.
     * @param {Object} data Request payload.
     * @param {Object} options Additional AJAX options.
     * @returns {jqXHR} jQuery AJAX request.
     */
    function remove(
        url,
        data = {},
        options = {}
    ) {
        return request({
            ...options,
            url,
            method: 'DELETE',
            data
        });
    }

    window.App.Core.Ajax = {
        request,
        get,
        post,
        put,
        patch,
        delete: remove
    };

})(window, window.jQuery);