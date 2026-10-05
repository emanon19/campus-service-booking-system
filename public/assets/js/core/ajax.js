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
 * - Attach CSRF headers through App.Core.Csrf.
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

    function buildHeaders(headers = {}) {
        const csrfHeaders =
            window.App.Core.Csrf
                ? window.App.Core.Csrf.getHeader()
                : {};

        return {
            Accept: 'application/json',
            ...csrfHeaders,
            ...headers
        };
    }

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