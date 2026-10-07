'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.Resources = {
    API_BASE: '/api/resources',

    getApiBase: function () {
        var page =
            document.getElementById('resourcesPage');

        if (
            page &&
            page.dataset &&
            typeof page.dataset.apiUrl === 'string' &&
            page.dataset.apiUrl.trim() !== ''
        ) {
            return page.dataset.apiUrl.replace(/\/+$/, '');
        }

        var pathname =
            window.location.pathname || '';

        var resourcesPath =
            pathname.replace(
                /\/resources\/?$/,
                ''
            );

        if (resourcesPath === '') {
            return this.API_BASE;
        }

        return (
            resourcesPath +
            '/api/resources'
        ).replace(
            /\/{2,}/g,
            '/'
        );
    },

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

    find: function (id) {
        return this.request(
            'GET',
            this.buildUrl(id)
        );
    },

    create: function (data) {
        return this.request(
            'POST',
            this.getApiBase(),
            {
                data: data
            }
        );
    },

    update: function (id, data) {
        return this.request(
            'PUT',
            this.buildUrl(id),
            {
                data: data
            }
        );
    },

    remove: function (id) {
        return this.request(
            'DELETE',
            this.buildUrl(id)
        );
    },

    deactivate: function (id) {
        return this.request(
            'PATCH',
            this.buildUrl(id) +
            '/deactivate'
        );
    },

    request: function (method, url, options) {
        options = options || {};
        options.method = method;
        options.url = url;

        return window.App.Core.Ajax.request(
            options
        );
    },

    handle: function (jqXHR, handlers) {
        return window.App.Core.Response.handle(
            jqXHR,
            handlers || {}
        );
    },

    buildUrl: function (id) {
        if (!this.isValidId(id)) {
            throw new Error(
                'Resource ID must be a positive integer.'
            );
        }

        return (
            this.getApiBase() +
            '/' +
            encodeURIComponent(id)
        );
    },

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

            if (key === 'is_active') {
                if (typeof value !== 'boolean') {
                    return;
                }
            }

            if (
                key === 'resource_type_id' ||
                key === 'location_id'
            ) {
                if (
                    !/^\d+$/.test(String(value)) ||
                    Number(value) <= 0
                ) {
                    return;
                }
            }

            cleaned[key] = value;
        });

        return cleaned;
    }
};