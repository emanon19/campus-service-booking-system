'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Alert = {
    /**
     * Create a Bootstrap alert element.
     *
     * @param {string} message
     * @param {string} type
     * @param {boolean} dismissible
     * @returns {jQuery}
     */
    create: function (message, type = 'info', dismissible = true) {
        const allowedTypes = [
            'primary',
            'secondary',
            'success',
            'danger',
            'warning',
            'info',
            'light',
            'dark'
        ];

        if (!allowedTypes.includes(type)) {
            type = 'info';
        }

        const $alert = $('<div>', {
            class: `alert alert-${type} app-alert`,
            role: 'alert',
            text: message
        });

        if (dismissible) {
            $alert.addClass('alert-dismissible fade show');

            const $button = $('<button>', {
                type: 'button',
                class: 'btn-close',
                'data-bs-dismiss': 'alert',
                'aria-label': 'Close'
            });

            $alert.append($button);
        }

        return $alert;
    },

    /**
     * Display an alert inside a container.
     *
     * @param {string|HTMLElement|jQuery} container
     * @param {string} message
     * @param {string} type
     * @param {boolean} dismissible
     * @returns {jQuery}
     */
    show: function (
        container,
        message,
        type = 'info',
        dismissible = true
    ) {
        const $alert = this.create(
            message,
            type,
            dismissible
        );

        $(container).empty().append($alert);

        return $alert;
    },

    /**
     * Remove all alerts from a container.
     *
     * @param {string|HTMLElement|jQuery} container
     */
    clear: function (container) {
        $(container)
            .find('.app-alert')
            .remove();
    },

    fromResponse: function (
        container,
        response,
        fallbackType = 'danger'
    ) {
        if (!response) {
            return null;
        }

        const message =
            App.Core.Response.getErrorMessage(
                response
            );

        const type =
            response.type ===
            App.Core.Response.TYPES.CONFLICT
                ? 'warning'
                : fallbackType;

        return this.show(
            container,
            message,
            type
        );
    },

    network: function (
        container,
        message = 'Unable to communicate with the server.'
    ) {
        return this.show(
            container,
            message,
            'danger'
        );
    }
};