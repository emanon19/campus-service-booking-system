'use strict';

/**
 * Campus Service Booking System
 *
 * Login page.
 *
 * Responsibilities:
 * - Submit login form through App.Core.Ajax.
 * - Handle API responses through App.Core.Response.
 * - Display validation errors.
 * - Display authentication errors.
 * - Prevent duplicate submissions.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking login page requires jQuery to be loaded.'
        );
    }

    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Auth = window.App.Pages.Auth || {};

    function Login() {
        const form = $('#login-form');
        const submitButton = $('#login-submit');
        const loginError = $('#login-error');

        if (!form.length) {
            return;
        }

        function clearErrors() {
            form.find('.is-invalid').removeClass(
                'is-invalid'
            );

            form.find('.invalid-feedback').text('');

            loginError
                .addClass('d-none')
                .text('');
        }

        function setFieldError(
            field,
            message
        ) {
            const input = form.find(
                '[name="' + field + '"]'
            );

            const errorElement = form.find(
                '#' + field + '-error'
            );

            input.addClass('is-invalid');

            errorElement.text(
                Array.isArray(message)
                    ? message.join(' ')
                    : String(message)
            );
        }

        function showLoginError(response) {
            const message =
                window.App.Core.Response.getErrorMessage(
                    response
                );

            loginError
                .removeClass('d-none')
                .text(message);
        }

        function setLoading(loading) {
            submitButton.prop(
                'disabled',
                loading
            );

            if (loading) {
                submitButton.data(
                    'original-text',
                    submitButton.text()
                );

                submitButton.text(
                    'Signing in...'
                );

                return;
            }

            submitButton.text(
                submitButton.data(
                    'original-text'
                ) || 'Sign in'
            );
        }

        function redirectAfterLogin(response) {
            const data =
                window.App.Core.Response.getData(
                    response
                );

            const redirectUrl =
                data?.redirect_url;

            window.location.href =
                redirectUrl || '/';
        }

        form.on('submit', function (event) {
            event.preventDefault();

            clearErrors();
            setLoading(true);

            const data = {
                email: String(
                    form.find('[name="email"]').val() || ''
                ).trim(),

                password: String(
                    form.find('[name="password"]').val() || ''
                )
            };

            const request =
                window.App.Core.Ajax.post(
                    form.attr('action'),
                    data
                );

            window.App.Core.Response.handle(
                request,
                {
                    success: function (response) {
                        redirectAfterLogin(
                            response
                        );
                    },

                    validation: function (response) {
                        const errors =
                            window.App.Core.Response
                                .getValidationErrors(
                                    response
                                );

                        Object.entries(errors).forEach(
                            function ([field, message]) {
                                setFieldError(
                                    field,
                                    message
                                );
                            }
                        );

                        if (
                            Object.keys(errors).length === 0
                        ) {
                            showLoginError(
                                response
                            );
                        }
                    },

                    authentication: function (response) {
                        showLoginError(
                            response
                        );
                    },

                    server: function (response) {
                        showLoginError(
                            response
                        );
                    },

                    network: function (response) {
                        showLoginError(
                            response
                        );
                    },

                    error: function (response) {
                        showLoginError(
                            response
                        );
                    },

                    complete: function () {
                        setLoading(false);
                    }
                }
            );
        });
    }

    window.App.Pages.Auth.Login = {
        init: Login
    };

})(window, window.jQuery);