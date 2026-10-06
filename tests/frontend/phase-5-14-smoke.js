'use strict';

/**
 * Campus Service Booking System
 *
 * Phase 5.14
 * Frontend/API integration smoke test.
 *
 * This file is intentionally NOT loaded by the
 * production application.
 *
 * Run from the browser console after the application
 * home page has fully loaded.
 */

(function (window) {
    const $ = window.jQuery;

    function assert(condition, message) {
        if (!condition) {
            throw new Error(
                `Phase 5.14 failed: ${message}`
            );
        }
    }

    function logSuccess(message) {
        console.log(
            `%cPASS%c ${message}`,
            'font-weight: bold;',
            ''
        );
    }

    function logSection(message) {
        console.log(
            `\n%c${message}%c`,
            'font-weight: bold;',
            ''
        );
    }

    function getBaseUrl() {
        const path =
            window.location.pathname;

        const indexPosition =
            path.lastIndexOf('/public/');

        if (indexPosition !== -1) {
            return path.substring(
                0,
                indexPosition + '/public'.length
            );
        }

        return '';
    }

    function requireDependencies() {
        assert(
            typeof $ === 'function',
            'jQuery is not available.'
        );

        assert(
            window.App &&
            window.App.Core,
            'App.Core is not available.'
        );

        assert(
            window.App.Core.Ajax,
            'App.Core.Ajax is not available.'
        );

        assert(
            window.App.Core.Response,
            'App.Core.Response is not available.'
        );

        logSuccess(
            `jQuery ${$.fn.jquery} is available.`
        );

        logSuccess(
            'App.Core.Ajax is available.'
        );

        logSuccess(
            'App.Core.Response is available.'
        );
    }

    async function testHealthEndpoint() {
        logSection(
            'Phase 5.14 — Frontend/API Integration'
        );

        requireDependencies();

        const Ajax =
            window.App.Core.Ajax;

        const Response =
            window.App.Core.Response;

        const baseUrl =
            getBaseUrl();

        const healthUrl =
            `${baseUrl}/health`;

        console.log(
            `Testing endpoint: ${healthUrl}`
        );

        const jqXHR =
            Ajax.get(healthUrl);

        assert(
            jqXHR &&
            typeof jqXHR.then === 'function',
            'Ajax.get() did not return a jqXHR/Promise-compatible object.'
        );

        logSuccess(
            'App.Core.Ajax.get() returned a jqXHR object.'
        );

        let payload;

        try {
            payload = await jqXHR;
        } catch (error) {
            throw new Error(
                `Health endpoint request failed: ${
                    error?.statusText ||
                    error?.message ||
                    'Unknown error'
                }`
            );
        }

        assert(
            payload &&
            typeof payload === 'object',
            'Health endpoint did not return a JSON object.'
        );

        assert(
            payload.success === true,
            'Health endpoint returned success=false.'
        );

        assert(
            Object.prototype.hasOwnProperty.call(
                payload,
                'data'
            ),
            'Success response does not contain the data property.'
        );

        logSuccess(
            'GET /health returned the expected API envelope.'
        );

        const response =
            Response.normalize(
                payload,
                200
            );

        assert(
            response && response.type === Response.TYPES.SUCCESS,
            'Response.normalize() did not recognize the successful response.'
        );

        assert(
            Response.getData(response) !== undefined,
            'Response.getData() did not return the API data.'
        );

        logSuccess(
            'App.Core.Response successfully normalized the API response.'
        );

        console.log(
            '\n%cPhase 5.14 PASSED%c',
            'font-weight: bold; font-size: 14px;',
            ''
        );

        return true;
    }

    window.App =
        window.App || {};

    window.App.Tests =
        window.App.Tests || {};

    window.App.Tests.Phase514 = {
        run: testHealthEndpoint
    };

})(window);