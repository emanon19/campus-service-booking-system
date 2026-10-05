'use strict';

/**
 * Campus Service Booking System
 *
 * Application AJAX helper.
 *
 * All application HTTP requests should go through this module.
 *
 * Responsibilities:
 * - HTTP method handling
 * - JSON request configuration
 * - JSON response expectation
 * - CSRF header support
 * - common request defaults
 * - consistent jQuery Deferred return value
 *
 * This module does NOT interpret application/business errors.
 * Response interpretation belongs to response.js in a later task.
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

    /**
     * Read the CSRF token from the document.
     *
     * The backend will eventually expose the token through
     * the application layout/meta tag or another centralized
     * mechanism.
     *
     * @returns {string|null}
     */
    function getCsrfToken() {
        const metaToken = $('meta[name="csrf-token"]').attr('content');

        if (metaToken) {
            return metaToken;
        }

        const inputToken = $('input[name="_token"]').first().val();

        if (inputToken) {
            return inputToken;
        }

        return null;
    }

    /**
     * Build request headers.
     *
     * @param {Object} headers
     * @returns {Object}
     */
    function buildHeaders(headers = {}) {
        const result = {
            Accept: 'application/json',
            ...headers
        };

        const csrfToken = getCsrfToken();

        if (csrfToken) {
            result['X-CSRF-TOKEN'] = csrfToken;
        }

        return result;
    }

    /**
     * Normalize the request configuration.
     *
     * @param {Object} options
     * @returns {Object}
     */
    function normalizeOptions(options = {}) {
        const method = String(
            options.method || options.type || 'GET'
        ).toUpperCase();

        const config = {
            url: options.url || '',
            method,
            headers: buildHeaders(options.headers || {}),
            timeout: options.timeout ?? DEFAULT_TIMEOUT,
            dataType: options.dataType || 'json',
            processData: options.processData ?? true,
            contentType: options.contentType,
            data: options.data,
            cache: options.cache ?? false
        };

        if (config.contentType === undefined) {
            config.contentType = 'application/json; charset=UTF-8';
        }

        return config;
    }

    /**
     * Prepare request data.
     *
     * GET/HEAD requests should use query parameters.
     * JSON API requests use a JSON request body.
     *
     * @param {Object} config
     * @returns {Object}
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

        if (
            config.data instanceof FormData
        ) {
            config.processData = false;
            config.contentType = false;

            return config;
        }

        if (
            typeof config.data === 'string'
        ) {
            return config;
        }

        config.data = JSON.stringify(config.data);
        config.processData = false;

        return config;
    }

    /**
     * Execute an AJAX request.
     *
     * @param {Object} options
     * @returns {jqXHR}
     */
    function request(options = {}) {
        let config = normalizeOptions(options);

        if (!config.url) {
            throw new Error(
                'App.Core.Ajax.request requires a URL.'
            );
        }

        config = prepareData(config);

        return $.ajax(config);
    }

    /**
     * Perform GET request.
     *
     * @param {string} url
     * @param {Object} data
     * @param {Object} options
     * @returns {jqXHR}
     */
    function get(url, data = {}, options = {}) {
        return request({
            ...options,
            url,
            method: 'GET',
            data
        });
    }

    /**
     * Perform POST request.
     *
     * @param {string} url
     * @param {Object|FormData|string} data
     * @param {Object} options
     * @returns {jqXHR}
     */
    function post(url, data = {}, options = {}) {
        return request({
            ...options,
            url,
            method: 'POST',
            data
        });
    }

    /**
     * Perform PUT request.
     *
     * @param {string} url
     * @param {Object|FormData|string} data
     * @param {Object} options
     * @returns {jqXHR}
     */
    function put(url, data = {}, options = {}) {
        return request({
            ...options,
            url,
            method: 'PUT',
            data
        });
    }

    /**
     * Perform PATCH request.
     *
     * @param {string} url
     * @param {Object|FormData|string} data
     * @param {Object} options
     * @returns {jqXHR}
     */
    function patch(url, data = {}, options = {}) {
        return request({
            ...options,
            url,
            method: 'PATCH',
            data
        });
    }

    /**
     * Perform DELETE request.
     *
     * @param {string} url
     * @param {Object} data
     * @param {Object} options
     * @returns {jqXHR}
     */
    function remove(url, data = {}, options = {}) {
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