'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourceTypesPage = {
    modal: null,

    /**
     * Initialize the Resource Type page UI.
     */
    init: function () {
        const $page = $('[data-resource-types-page]');

        if (!$page.length) {
            return;
        }

        this.modal = document.getElementById(
            'resourceTypeModal'
        );

        this.bindEvents();
    },

    /**
     * Bind Resource Type page UI events.
     */
    bindEvents: function () {
        const self = this;

        $('[data-resource-type-create]').on(
            'click',
            function () {
                self.openCreate();
            }
        );

        $('[data-resource-type-form]').on(
            'submit',
            function (event) {
                event.preventDefault();

                self.handleSubmit(this);
            }
        );

        $('[data-resource-type-search]').on(
            'input',
            function () {
                self.renderLocalState();
            }
        );

        $('[data-resource-type-status]').on(
            'change',
            function () {
                self.renderLocalState();
            }
        );

        $('[data-resource-type-approval]').on(
            'change',
            function () {
                self.renderLocalState();
            }
        );
    },

    /**
     * Open the form for creating a Resource Type.
     */
    openCreate: function () {
        const $modal = $(this.modal);

        if (!$modal.length) {
            return;
        }

        this.resetForm();

        $('[data-resource-type-modal-title]')
            .text('Add Resource Type');

        $('[data-resource-type-submit]')
            .text('Save Resource Type');

        window.App.Components.Modal.show(
            $modal
        );
    },

    /**
     * Open the form for editing a Resource Type.
     *
     * @param {Object} resourceType Resource Type data.
     */
    openEdit: function (resourceType) {
        if (
            !resourceType ||
            !resourceType.id
        ) {
            return;
        }

        const $modal = $(this.modal);

        this.resetForm();

        $('[data-resource-type-id]')
            .val(resourceType.id);

        $('[data-resource-type-name]')
            .val(resourceType.name || '');

        $('[data-resource-type-description]')
            .val(resourceType.description || '');

        $('[data-resource-type-approval-input]')
            .prop(
                'checked',
                resourceType.requires_approval === true
            );

        $('[data-resource-type-active-input]')
            .prop(
                'checked',
                resourceType.is_active === true
            );

        $('[data-resource-type-modal-title]')
            .text('Edit Resource Type');

        $('[data-resource-type-submit]')
            .text('Update Resource Type');

        window.App.Components.Modal.show(
            $modal
        );
    },

    /**
     * Reset the Resource Type form.
     */
    resetForm: function () {
        const $form = $(
            '[data-resource-type-form]'
        );

        if (
            window.App.Components.Modal &&
            typeof window.App.Components.Modal
                .resetForm === 'function'
        ) {
            window.App.Components.Modal.resetForm(
                this.modal
            );
        } else {
            $form[0]?.reset();
        }

        $('[data-resource-type-id]').val('');

        $('[data-resource-type-is-active]')
            .prop('checked', true);
    },

    /**
     * Handle local form submission.
     *
     * API integration is implemented in Task 8.14.
     *
     * @param {HTMLFormElement|HTMLElement|jQuery} form
     */
    handleSubmit: function (form) {
        const $form = $(form);

        if (
            !window.App.Components.Form
        ) {
            return;
        }

        window.App.Components.Form.clearErrors(
            $form
        );

        const name = String(
            $form
                .find('[name="name"]')
                .val() || ''
        ).trim();

        if (name === '') {
            window.App.Components.Form.setError(
                $form.find('[name="name"]'),
                'Resource type name is required.'
            );

            return;
        }

        window.App.Components.Modal.hide(
            this.modal
        );
    },

    /**
     * Render the current local UI state.
     *
     * API data rendering is implemented in Task 8.14.
     */
    renderLocalState: function () {
        return;
    }
};

window.App.Pages.Resources.init = function () {
    if (
        window.App.Pages.Resources.ResourceTypesPage &&
        typeof window.App.Pages.Resources
            .ResourceTypesPage.init === 'function'
    ) {
        window.App.Pages.Resources
            .ResourceTypesPage
            .init();
    }
};