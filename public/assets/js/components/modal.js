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

        if (!element || typeof bootstrap === 'undefined') {
            return null;
        }

        return bootstrap.Modal.getOrCreateInstance(element);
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
    }
};