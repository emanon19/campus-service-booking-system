'use strict';

/**
 * Campus Service Booking System
 *
 * CSRF token management.
 *
 * Responsibilities:
 * - Read the current CSRF token.
 * - Store/update the token received from the backend.
 * - Provide the token to the AJAX layer.
 *
 * This module does not validate CSRF tokens.
 * Validation belongs to the backend CsrfMiddleware.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking CSRF helper requires jQuery to be loaded.'
        );
    }

    window.App = window.App || {};
    window.App.Core = window.App.Core || {};

    let token = null;

    /**
     * Read the CSRF token from the page metadata.
     *
     * @returns {string|null} CSRF token or null.
     */
    function readMetaToken() {
        const value = $('meta[name="csrf-token"]')
            .attr('content');

        return value
            ? String(value)
            : null;
    }

    /**
     * Read a CSRF token from a form input.
     *
     * @returns {string|null} CSRF token or null.
     */
    function readInputToken() {
        const value = $('input[name="_token"]')
            .first()
            .val();

        return value
            ? String(value)
            : null;
    }

    /**
     * Get the current CSRF token.
     *
     * @returns {string|null} CSRF token or null.
     */
    function getToken() {
        if (token) {
            return token;
        }

        token =
            readMetaToken() ||
            readInputToken();

        return token;
    }

    /**
     * Store a CSRF token and update the page metadata.
     *
     * @param {string|null} value CSRF token.
     * @returns {void}
     */
    function setToken(value) {
        if (
            value === null ||
            value === undefined ||
            value === ''
        ) {
            return;
        }

        token = String(value);

        let $meta = $('meta[name="csrf-token"]');

        if (!$meta.length) {
            $meta = $('<meta>', {
                name: 'csrf-token'
            });

            $('head').append($meta);
        }

        $meta.attr(
            'content',
            token
        );
    }

    
    /**
     * Clear the client-side CSRF token from all supported sources.
     *
     * @returns {void}
     */
    function clearToken() {
        token = null;

        $('meta[name="csrf-token"]')
            .removeAttr('content');

        $('input[name="_token"]')
            .val('');
    }

    /**
     * Build the CSRF request header.
     *
     * @returns {Object} CSRF request header or empty object.
     */
    function getHeader() {
        const currentToken = getToken();

        if (!currentToken) {
            return {};
        }

        return {
            'X-CSRF-TOKEN': currentToken
        };
    }

    window.App.Core.Csrf = {
        getToken,
        setToken,
        clearToken,
        getHeader
    };

})(window, window.jQuery);