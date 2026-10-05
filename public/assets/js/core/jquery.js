'use strict';

/**
 * Campus Service Booking System
 *
 * jQuery foundation.
 *
 * This file provides application-level wrappers around jQuery.
 * It must not contain API/business logic.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking requires jQuery to be loaded before jquery.js.'
        );
    }

    window.App = window.App || {};
    window.App.Core = window.App.Core || {};

    /**
     * Application jQuery reference.
     */
    window.App.$ = $;

    /**
     * Execute a callback when the DOM is ready.
     *
     * @param {Function} callback
     * @returns {jQuery}
     */
    window.App.Core.ready = function (callback) {
        if (typeof callback !== 'function') {
            throw new TypeError(
                'App.Core.ready requires a function.'
            );
        }

        return $(callback);
    };

    /**
     * Create a debounced function.
     *
     * @param {Function} callback
     * @param {number} delay
     * @returns {Function}
     */
    window.App.Core.debounce = function (callback, delay = 300) {
        if (typeof callback !== 'function') {
            throw new TypeError(
                'App.Core.debounce requires a function.'
            );
        }

        let timeoutId = null;

        return function (...args) {
            const context = this;

            window.clearTimeout(timeoutId);

            timeoutId = window.setTimeout(function () {
                callback.apply(context, args);
            }, delay);
        };
    };

    /**
     * Create a throttled function.
     *
     * @param {Function} callback
     * @param {number} interval
     * @returns {Function}
     */
    window.App.Core.throttle = function (
        callback,
        interval = 100
    ) {
        if (typeof callback !== 'function') {
            throw new TypeError(
                'App.Core.throttle requires a function.'
            );
        }

        let lastExecution = 0;
        let timeoutId = null;

        return function (...args) {
            const context = this;
            const now = Date.now();
            const remaining = interval - (now - lastExecution);

            if (remaining <= 0) {
                if (timeoutId !== null) {
                    window.clearTimeout(timeoutId);
                    timeoutId = null;
                }

                lastExecution = now;

                callback.apply(context, args);

                return;
            }

            if (timeoutId === null) {
                timeoutId = window.setTimeout(function () {
                    lastExecution = Date.now();
                    timeoutId = null;

                    callback.apply(context, args);
                }, remaining);
            }
        };
    };

    /**
     * Serialize a form into a plain object.
     *
     * @param {string|HTMLElement|jQuery} form
     * @returns {Object}
     */
    window.App.Core.serializeForm = function (form) {
        const $form = $(form);

        if (!$form.length) {
            return {};
        }

        const serialized = $form.serializeArray();
        const data = {};

        serialized.forEach(function (item) {
            if (Object.prototype.hasOwnProperty.call(data, item.name)) {
                if (!Array.isArray(data[item.name])) {
                    data[item.name] = [data[item.name]];
                }

                data[item.name].push(item.value);

                return;
            }

            data[item.name] = item.value;
        });

        return data;
    };

    /**
     * Escape text for safe HTML insertion.
     *
     * @param {*} value
     * @returns {string}
     */
    window.App.Core.escapeHtml = function (value) {
        return $('<div>')
            .text(value ?? '')
            .html();
    };

})(window, window.jQuery);