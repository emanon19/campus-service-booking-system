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

        $form.find('.app-field-invalid')
            .removeClass('app-field-invalid');

        $form.find('.app-field-error')
            .remove();

        $form.find('[aria-invalid="true"]')
            .removeAttr('aria-invalid');

        $form.find('[aria-describedby]')
            .each(function () {
                const $field = $(this);

                const describedBy =
                    String(
                        $field.attr(
                            'aria-describedby'
                        ) || ''
                    );

                const remainingIds =
                    describedBy
                        .split(/\s+/)
                        .filter(Boolean)
                        .filter(function (id) {
                            return !id.endsWith(
                                '-error'
                            );
                        });

                if (remainingIds.length > 0) {
                    $field.attr(
                        'aria-describedby',
                        remainingIds.join(' ')
                    );
                } else {
                    $field.removeAttr(
                        'aria-describedby'
                    );
                }
            });
    },

    /**
     * Set a validation error for a field.
     *
     * @param {string|HTMLElement|jQuery} field
     * @param {string|Array} message
     */
    setError: function (field, message) {
        const $field = $(field);

        if (!$field.length) {
            return;
        }

        $field
            .addClass(
                'is-invalid app-field-invalid'
            )
            .attr(
                'aria-invalid',
                'true'
            );

        const fieldId = $field.attr('id');

        const $error = $('<div>', {
            class: 'app-field-error',
            role: 'alert'
        });

        if (Array.isArray(message)) {
            const messages = message
                .filter(function (item) {
                    return (
                        item !== null &&
                        item !== undefined &&
                        String(item).trim() !== ''
                    );
                })
                .map(function (item) {
                    return String(item);
                });

            if (messages.length === 0) {
                return;
            }

            if (messages.length === 1) {
                $error.text(messages[0]);
            } else {
                const $list = $('<ul>', {
                    class: 'mb-0 ps-3'
                });

                messages.forEach(function (item) {
                    $('<li>', {
                        text: item
                    }).appendTo($list);
                });

                $error.append($list);
            }
        } else {
            $error.text(String(message));
        }

        if (fieldId) {
            const errorId = `${fieldId}-error`;

            $error.attr(
                'id',
                errorId
            );

            $field.attr(
                'aria-describedby',
                errorId
            );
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

        if (
            !errors ||
            typeof errors !== 'object' ||
            Array.isArray(errors)
        ) {
            return;
        }

        Object.entries(errors).forEach(
            ([fieldName, message]) => {
                const $field = $form.find(
                    `[name="${CSS.escape(fieldName)}"]`
                );

                if ($field.length) {
                    this.setError(
                        $field,
                        message
                    );
                }
            }
        );
    },

    /**
     * Apply validation errors from the standardized
     * frontend response object.
     *
     * @param {string|HTMLElement|jQuery} form
     * @param {Object} response
     */
    setResponseErrors: function (
        form,
        response
    ) {
        if (
            !response ||
            !window.App.Core ||
            !window.App.Core.Response
        ) {
            return;
        }

        const Response =
            window.App.Core.Response;

        if (
            response.type !==
            Response.TYPES.VALIDATION
        ) {
            return;
        }

        const errors =
            Response.getValidationErrors(
                response
            );

        this.setErrors(
            form,
            errors
        );
    },

    /**
     * Set a form into a submitting state.
     *
     * The submit button is disabled and its original
     * content is preserved for later restoration.
     *
     * @param {string|HTMLElement|jQuery} form
     * @param {string} loadingText
     */
    startSubmitting: function (
        form,
        loadingText = 'Saving...'
    ) {
        const $form = $(form);

        if (!$form.length) {
            return false;
        }

        if (
            $form.data(
                'app-form-submitting'
            ) === true
        ) {
            return false;
        }

        const $submit =
            $form.find(
                '[type="submit"]'
            ).first();

        $form.data(
            'app-form-submitting',
            true
        );

        $form.attr(
            'aria-busy',
            'true'
        );

        if (
            $submit.length &&
            window.App.Components.Loading
        ) {
            window.App.Components.Loading.button(
                $submit,
                loadingText
            );
        }

        return true;
    },

    /**
     * Restore a form from its submitting state.
     *
     * @param {string|HTMLElement|jQuery} form
     */
    stopSubmitting: function (form) {
        const $form = $(form);

        if (!$form.length) {
            return;
        }

        const $submit =
            $form.find(
                '[type="submit"]'
            ).first();

        if (
            $submit.length &&
            window.App.Components.Loading
        ) {
            window.App.Components.Loading
                .resetButton($submit);
        }

        $form
            .removeAttr('aria-busy')
            .removeData(
                'app-form-submitting'
            );
    },

    /**
     * Check whether the form is currently submitting.
     *
     * @param {string|HTMLElement|jQuery} form
     * @returns {boolean}
     */
    isSubmitting: function (form) {
        return $(form).data(
            'app-form-submitting'
        ) === true;
    },

    /**
     * Reset a form and remove validation state.
     *
     * @param {string|HTMLElement|jQuery} form
     */
    reset: function (form) {
        const $form = $(form);

        if (!$form.length) {
            return;
        }

        this.stopSubmitting($form);

        $form[0]?.reset();

        this.clearErrors($form);
    }
};