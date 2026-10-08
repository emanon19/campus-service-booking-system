'use strict';

window.App = window.App || {};

window.App.Pages = window.App.Pages || {};

window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourcesShow = {

    state: {
        resourceId: null
    },

    init: function () {
        var page =
            document.getElementById(
                'resourceShowPage'
            );

        if (!page) {
            return;
        }

        var resourceId =
            page.dataset.resourceId;

        if (!this.isPositiveInteger(resourceId)) {
            this.showAlert(
                'Invalid resource ID.',
                'danger'
            );

            return;
        }

        this.state.resourceId =
            Number(resourceId);

        this.bindEvents();
        this.load();
    },

    bindEvents: function () {
        var deleteButton =
            document.querySelector(
                '[data-resource-action="delete"]'
            );

        if (deleteButton) {
            deleteButton.addEventListener(
                'click',
                function (event) {
                    event.preventDefault();
                    this.delete();
                }.bind(this)
            );
        }

        var activateButton =
            document.querySelector(
                '[data-resource-action="activate"]'
            );

        if (activateButton) {
            activateButton.addEventListener(
                'click',
                function (event) {
                    event.preventDefault();
                    this.activate();
                }.bind(this)
            );
        }

        var deactivateButton =
            document.querySelector(
                '[data-resource-action="deactivate"]'
            );

        if (deactivateButton) {
            deactivateButton.addEventListener(
                'click',
                function (event) {
                    event.preventDefault();
                    this.deactivate();
                }.bind(this)
            );
        }
    },

    load: function () {
        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        this.showLoading();

        var request =
            window.App.Core.Ajax.request({
                method: 'GET',
                url:
                    apiUrl +
                    '/' +
                    encodeURIComponent(
                        this.state.resourceId
                    )
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleSuccess.bind(
                        this
                    ),
                error:
                    this.handleError.bind(
                        this
                    ),
                network:
                    this.handleError.bind(
                        this
                    )
            }
        );
    },

    /**
     * Handle successful resource retrieval.
     *
     * @param {Object} response API response.
     */
    handleSuccess: function (response) {
        var resource =
            window.App.Core.Response.getData(
                response
            );

        if (
            !resource ||
            typeof resource !== 'object'
        ) {
            this.showAlert(
                'Resource data could not be loaded.',
                'danger'
            );

            return;
        }

        this.render(resource);
        this.clearAlert();
    },

    /**
     * Handle resource retrieval failure.
     *
     * @param {Object} response API response.
     */
    handleError: function (response) {
        var message =
            this.getErrorMessage(
                response
            );

        this.showAlert(
            message ||
                'Unable to load resource.',
            'danger'
        );
    },

    /**
     * Render resource information.
     *
     * @param {Object} resource Resource data.
     */
    render: function (resource) {
        var isActive =
            this.parseBoolean(
                resource.is_active
            );

        this.setText(
            'resource-id',
            resource.id
        );

        this.setText(
            'resource-code',
            resource.code
        );

        this.setText(
            'resource-name',
            resource.name
        );

        this.setText(
            'resource-type',
            resource.resource_type_name ??
                resource.resource_type_id
        );

        this.setText(
            'resource-location',
            resource.location_name ??
                resource.location_id
        );

        this.setText(
            'resource-description',
            resource.description ||
                '—'
        );

        this.setText(
            'resource-capacity',
            resource.capacity ??
                '—'
        );

        this.setText(
            'resource-status',
            this.formatStatus(
                resource.status
            )
        );

        this.setText(
            'resource-active',
            isActive
                ? 'Active'
                : 'Inactive'
        );

        this.setText(
            'resource-created-at',
            resource.created_at ||
                '—'
        );

        this.setText(
            'resource-updated-at',
            resource.updated_at ||
                '—'
        );

        this.updateActionButtons(
            isActive
        );
    },

    /**
     * Update resource activation action visibility.
     *
     * @param {boolean} isActive Current resource active state.
     */
    updateActionButtons: function (isActive) {
        var activateButton =
            document.querySelector(
                '[data-resource-action="activate"]'
            );

        var deactivateButton =
            document.querySelector(
                '[data-resource-action="deactivate"]'
            );

        if (activateButton) {
            activateButton.hidden =
                isActive;
        }

        if (deactivateButton) {
            deactivateButton.hidden =
                !isActive;
        }
    },

    showLoading: function () {
        var elements =
            document.querySelectorAll(
                '[data-resource-loading]'
            );

        elements.forEach(
            function (element) {
                element.textContent =
                    'Loading...';
            }
        );
    },

    /**
     * Delete the current resource.
     */
    delete: function () {
        if (
            !this.isPositiveInteger(
                this.state.resourceId
            )
        ) {
            return;
        }

        if (
            !window.confirm(
                'Are you sure you want to delete this resource?'
            )
        ) {
            return;
        }

        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        var request =
            window.App.Core.Ajax.request({
                method: 'DELETE',
                url:
                    apiUrl +
                    '/' +
                    encodeURIComponent(
                        this.state.resourceId
                    )
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleDeleteSuccess.bind(
                        this
                    ),
                error:
                    this.handleError.bind(
                        this
                    ),
                network:
                    this.handleError.bind(
                        this
                    )
            }
        );
    },

    handleDeleteSuccess: function () {
        var pageUrl =
            this.getPageUrl();

        if (pageUrl) {
            window.location.href =
                pageUrl;

            return;
        }

        this.showAlert(
            'Resource deleted successfully.',
            'success'
        );
    },

    /**
     * Deactivate the current resource.
     */
    deactivate: function () {
        if (
            !this.isPositiveInteger(
                this.state.resourceId
            )
        ) {
            return;
        }

        if (
            !window.confirm(
                'Are you sure you want to deactivate this resource?'
            )
        ) {
            return;
        }

        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        var request =
            window.App.Core.Ajax.request({
                method: 'PATCH',
                url:
                    apiUrl +
                    '/' +
                    encodeURIComponent(
                        this.state.resourceId
                    ) +
                    '/deactivate'
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleDeactivateSuccess.bind(
                        this
                    ),
                error:
                    this.handleError.bind(
                        this
                    ),
                network:
                    this.handleError.bind(
                        this
                    )
            }
        );
    },

    handleDeactivateSuccess: function () {
        this.showAlert(
            'Resource deactivated successfully.',
            'success'
        );

        this.load();
    },

    /**
     * Activate the current resource.
     */
    activate: function () {
        if (
            !this.isPositiveInteger(
                this.state.resourceId
            )
        ) {
            return;
        }

        if (
            !window.confirm(
                'Are you sure you want to activate this resource?'
            )
        ) {
            return;
        }

        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        var request =
            window.App.Core.Ajax.request({
                method: 'PATCH',
                url:
                    apiUrl +
                    '/' +
                    encodeURIComponent(
                        this.state.resourceId
                    ) +
                    '/activate'
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleActivateSuccess.bind(
                        this
                    ),
                error:
                    this.handleError.bind(
                        this
                    ),
                network:
                    this.handleError.bind(
                        this
                    )
            }
        );
    },

    handleActivateSuccess: function () {
        this.showAlert(
            'Resource activated successfully.',
            'success'
        );

        this.load();
    },

    getApiUrl: function () {
        var page =
            document.getElementById(
                'resourceShowPage'
            );

        if (
            !page ||
            !page.dataset ||
            typeof page.dataset.apiUrl !==
                'string'
        ) {
            return '';
        }

        return page.dataset.apiUrl
            .trim()
            .replace(
                /\/+$/,
                ''
            );
    },

    getPageUrl: function () {
        var page =
            document.getElementById(
                'resourceShowPage'
            );

        if (
            !page ||
            !page.dataset ||
            typeof page.dataset.pageUrl !==
                'string'
        ) {
            return '';
        }

        return page.dataset.pageUrl
            .trim()
            .replace(
                /\/+$/,
                ''
            );
    },

    setText: function (
        id,
        value
    ) {
        var element =
            document.getElementById(id);

        if (!element) {
            return;
        }

        element.textContent =
            value === null ||
            value === undefined ||
            value === ''
                ? '—'
                : String(value);
    },

    showAlert: function (
        message,
        type
    ) {
        var alert =
            document.getElementById(
                'resource-show-alert'
            );

        if (!alert) {
            return;
        }

        alert.className =
            'alert alert-' +
            type;

        alert.textContent =
            message;
    },

    clearAlert: function () {
        var alert =
            document.getElementById(
                'resource-show-alert'
            );

        if (!alert) {
            return;
        }

        alert.className = '';
        alert.textContent = '';
    },

    /**
     * Get a normalized resource status label.
     *
     * @param {string|null} status Resource status.
     * @returns {string} Formatted status.
     */
    formatStatus: function (status) {
        if (
            typeof status !== 'string' ||
            status.trim() === ''
        ) {
            return '—';
        }

        return status
            .charAt(0)
            .toUpperCase() +
            status
                .slice(1)
                .toLowerCase();
    },

    parseBoolean: function (value) {
        if (typeof value === 'boolean') {
            return value;
        }

        if (typeof value === 'number') {
            return value === 1;
        }

        if (typeof value === 'string') {
            return (
                value === '1' ||
                value.toLowerCase() ===
                    'true'
            );
        }

        return false;
    },

    isPositiveInteger: function (value) {
        return (
            Number.isInteger(
                Number(value)
            ) &&
            Number(value) > 0
        );
    },

    /**
     * Extract an API error message.
     *
     * @param {Object} response API response.
     * @returns {string} Error message.
     */
    getErrorMessage: function (
        response
    ) {
        if (
            response &&
            response.raw
        ) {
            if (
                typeof response.raw.message ===
                    'string' &&
                response.raw.message.trim() !== ''
            ) {
                return response.raw.message;
            }

            if (
                response.raw.error &&
                typeof response.raw.error.message ===
                    'string'
            ) {
                return response.raw.error.message;
            }
        }

        return '';
    }
};

(function () {
    var init =
        function () {
            window.App.Pages.Resources
                .ResourcesShow
                .init();
        };

    if (
        window.App &&
        window.App.Core &&
        typeof window.App.Core.ready ===
            'function'
    ) {
        window.App.Core.ready(init);
        return;
    }

    if (
        document.readyState ===
        'loading'
    ) {
        document.addEventListener(
            'DOMContentLoaded',
            init
        );
    } else {
        init();
    }
})();