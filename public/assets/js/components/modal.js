'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Modal = {
    /**
     * Get a Bootstrap modal instance.
     *
     * @param {string|HTMLElement|jQuery} modal
     * @returns {bootstrap.Modal|null}
     */
    getInstance: function (modal) {
        const element = $(modal)[0];

        if (
            !element ||
            typeof bootstrap === 'undefined' ||
            !bootstrap.Modal
        ) {
            return null;
        }

        return bootstrap.Modal.getOrCreateInstance(
            element
        );
    },

    /**
     * Show a Bootstrap modal.
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    show: function (modal) {
        const instance = this.getInstance(modal);

        if (instance) {
            instance.show();
        }
    },

    /**
     * Hide a Bootstrap modal.
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    hide: function (modal) {
        const instance = this.getInstance(modal);

        if (instance) {
            instance.hide();
        }
    },

    /**
     * Toggle a Bootstrap modal.
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    toggle: function (modal) {
        const instance = this.getInstance(modal);

        if (instance) {
            instance.toggle();
        }
    },

    /**
     * Reset the form contained inside a modal.
     *
     * This also clears frontend validation state.
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    resetForm: function (modal) {
        const $modal = $(modal);

        if (!$modal.length) {
            return;
        }

        const $form = $modal.find('form').first();

        if (!$form.length) {
            return;
        }

        if (
            window.App.Components.Form &&
            typeof window.App.Components.Form.reset === 'function'
        ) {
            window.App.Components.Form.reset($form);

            return;
        }

        $form[0]?.reset();
    },

    /**
     * Prepare a modal for a new form interaction.
     *
     * Clears old validation errors and resets the form.
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    prepareForm: function (modal) {
        const $modal = $(modal);

        if (!$modal.length) {
            return;
        }

        this.resetForm($modal);

        if (
            window.App.Components.Alert &&
            typeof window.App.Components.Alert.clear === 'function'
        ) {
            const $alerts = $modal.find(
                '[data-app-alert-container]'
            );

            $alerts.each(function () {
                window.App.Components.Alert.clear(
                    this
                );
            });
        }
    },

    /**
     * Bind standard modal form lifecycle behavior.
     *
     * Supported data attributes:
     *
     * data-app-modal
     * data-app-modal-form
     *
     * Example:
     *
     * <div
     *     id="resourceModal"
     *     class="modal fade"
     *     data-app-modal
     * >
     *     <form data-app-modal-form>
     *         ...
     *     </form>
     * </div>
     *
     * @param {string|HTMLElement|jQuery} modal
     */
    bindForm: function (modal) {
        const $modal = $(modal);

        if (!$modal.length) {
            return;
        }

        const $form = $modal
            .find('form[data-app-modal-form]')
            .first();

        if (!$form.length) {
            return;
        }

        if ($modal.data('app-modal-form-bound')) {
            return;
        }

        $modal.data(
            'app-modal-form-bound',
            true
        );

        $modal.on(
            'show.bs.modal',
            function () {
                if (
                    $modal.data(
                        'app-modal-preserve-form'
                    ) !== true
                ) {
                    window.App.Components.Modal
                        .prepareForm($modal);
                }
            }
        );

        $modal.on(
            'hidden.bs.modal',
            function () {
                if (
                    $modal.data(
                        'app-modal-preserve-form'
                    ) !== true
                ) {
                    window.App.Components.Modal
                        .prepareForm($modal);
                }
            }
        );
    },

    /**
     * Bind all modal forms on the current page.
     */
    bindAll: function () {
        $('[data-app-modal]').each(function () {
            window.App.Components.Modal.bindForm(
                this
            );
        });
    }
};