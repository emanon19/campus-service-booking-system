'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Form = {
    /**
     * Clear validation errors from a form.
     *
     * @param {string|HTMLElement|jQuery} form
     */
    clearErrors: function (form) {
        const $form = $(form);

        $form.find('.is-invalid')
            .removeClass('is-invalid');

        $form.find('.app-field-error')
            .remove();

        $form.find('[aria-invalid="true"]')
            .removeAttr('aria-invalid');
    },

    /**
     * Set a validation error for a field.
     *
     * @param {string|HTMLElement|jQuery} field
     * @param {string} message
     */
    setError: function (field, message) {
        const $field = $(field);

        if (!$field.length) {
            return;
        }

        $field
            .addClass('is-invalid app-field-invalid')
            .attr('aria-invalid', 'true');

        const fieldId = $field.attr('id');

        const $error = $('<div>', {
            class: 'app-field-error',
            role: 'alert',
            text: message
        });

        if (fieldId) {
            const errorId = `${fieldId}-error`;

            $error.attr('id', errorId);

            $field.attr('aria-describedby', errorId);
        }

        $field.after($error);
    },

    /**
     * Set multiple validation errors.
     *
     * @param {string|HTMLElement|jQuery} form
     * @param {Object} errors
     */
    setErrors: function (form, errors) {
        const $form = $(form);

        this.clearErrors($form);

        if (!errors || typeof errors !== 'object') {
            return;
        }

        Object.entries(errors).forEach(([fieldName, message]) => {
            const $field = $form.find(
                `[name="${CSS.escape(fieldName)}"]`
            );

            if ($field.length) {
                this.setError($field, String(message));
            }
        });
    },

    /**
     * Reset a form and remove validation state.
     *
     * @param {string|HTMLElement|jQuery} form
     */
    reset: function (form) {
        const $form = $(form);

        $form[0]?.reset();

        this.clearErrors($form);
    }
};