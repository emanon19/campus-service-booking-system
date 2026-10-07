'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourcesForm = {
    state: {
        submitting: false
    },

    init: function () {
        var page =
            document.getElementById(
                'resourceFormPage'
            );

        var form =
            document.getElementById(
                'resource-form'
            );

        if (!page || !form) {
            return;
        }

        this.bindEvents(form);
        this.loadOptions();
    },

    /**
     * Bind resource form events.
     *
     * @param {HTMLFormElement} form Resource form.
     */
    bindEvents: function (form) {
        form.addEventListener(
            'submit',
            function (event) {
                event.preventDefault();

                this.submit(form);
            }.bind(this)
        );
    },

    loadOptions: function () {
        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        var apiRoot =
            apiUrl.replace(
                /\/api\/resources$/,
                ''
            );

        this.loadResourceTypes(
            apiRoot
        );

        this.loadLocations(
            apiRoot
        );
    },

    /**
     * Load resource types for the form.
     *
     * @param {string} apiRoot Application API root.
     */
    loadResourceTypes: function (
        apiRoot
    ) {
        var request =
            window.App.Core.Ajax.request({
                method: 'GET',
                url:
                    apiRoot +
                    '/api/resource-types',
                data: {
                    limit: 100
                }
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleResourceTypesLoaded
                        .bind(this),
                error:
                    this.handleOptionsError
                        .bind(this),
                network:
                    this.handleOptionsError
                        .bind(this)
            }
        );
    },

    /**
     * Load locations for the form.
     *
     * @param {string} apiRoot Application API root.
     */
    loadLocations: function (
        apiRoot
    ) {
        var request =
            window.App.Core.Ajax.request({
                method: 'GET',
                url:
                    apiRoot +
                    '/api/locations',
                data: {
                    limit: 100
                }
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleLocationsLoaded
                        .bind(this),
                error:
                    this.handleOptionsError
                        .bind(this),
                network:
                    this.handleOptionsError
                        .bind(this)
            }
        );
    },

    /**
     * Populate the resource type select.
     *
     * @param {Object} response API response.
     */
    handleResourceTypesLoaded: function (
        response
    ) {
        var data =
            window.App.Core.Response.getData(
                response
            );

        var items =
            Array.isArray(data)
                ? data
                : [];

        var select =
            document.getElementById(
                'resource-type'
            );

        if (!select) {
            select =
                document.querySelector(
                    '[name="resource_type_id"]'
                );
        }

        if (!select) {
            return;
        }

        select.innerHTML =
            '<option value="">Select resource type</option>';

        items.forEach(
            function (resourceType) {
                if (
                    !resourceType ||
                    !this.isPositiveInteger(
                        resourceType.id
                    )
                ) {
                    return;
                }

                var option =
                    document.createElement(
                        'option'
                    );

                option.value =
                    String(
                        resourceType.id
                    );

                option.textContent =
                    resourceType.name || '';

                select.appendChild(
                    option
                );
            }.bind(this)
        );
    },

    /**
     * Populate the location select.
     *
     * @param {Object} response API response.
     */
    handleLocationsLoaded: function (
        response
    ) {
        var data =
            window.App.Core.Response.getData(
                response
            );

        var items =
            Array.isArray(data)
                ? data
                : [];

        var select =
            document.getElementById(
                'resource-location'
            );

        if (!select) {
            select =
                document.querySelector(
                    '[name="location_id"]'
                );
        }

        if (!select) {
            return;
        }

        select.innerHTML =
            '<option value="">Select location</option>';

        items.forEach(
            function (location) {
                if (
                    !location ||
                    !this.isPositiveInteger(
                        location.id
                    )
                ) {
                    return;
                }

                var option =
                    document.createElement(
                        'option'
                    );

                option.value =
                    String(
                        location.id
                    );

                option.textContent =
                    location.name || '';

                select.appendChild(
                    option
                );
            }.bind(this)
        );
    },

    handleOptionsError: function () {
        this.showAlert(
            'Unable to load resource types or locations.',
            'danger'
        );
    },

    /**
     * Submit the resource form.
     *
     * @param {HTMLFormElement} form Resource form.
     */
    submit: function (form) {
        if (this.state.submitting) {
            return;
        }

        this.clearErrors();

        var data =
            this.serializeForm(form);

        var validation =
            this.validate(data);

        if (!validation.valid) {
            this.renderErrors(
                validation.errors
            );

            return;
        }

        this.setSubmitting(
            form,
            true
        );

        var apiUrl =
            this.getApiUrl();

        if (!apiUrl) {
            this.setSubmitting(
                form,
                false
            );

            this.showAlert(
                'Resource API URL is not configured.',
                'danger'
            );

            return;
        }

        var request =
            window.App.Core.Ajax.request({
                method: 'POST',
                url: apiUrl,
                data: data
            });

        window.App.Core.Response.handle(
            request,
            {
                success:
                    this.handleSuccess.bind(
                        this,
                        form
                    ),
                error:
                    this.handleError.bind(
                        this,
                        form
                    ),
                network:
                    this.handleError.bind(
                        this,
                        form
                    )
            }
        );
    },

    /**
     * Serialize the resource form.
     *
     * @param {HTMLFormElement} form Resource form.
     * @returns {Object<string, mixed>} Form data.
     */
    serializeForm: function (form) {
        var formData =
            new FormData(form);

        var data = {};

        formData.forEach(
            function (value, key) {
                data[key] = value;
            }
        );

        if (
            Object.prototype.hasOwnProperty.call(
                data,
                'resource_type_id'
            )
        ) {
            data.resource_type_id =
                Number(
                    data.resource_type_id
                );
        }

        if (
            Object.prototype.hasOwnProperty.call(
                data,
                'location_id'
            )
        ) {
            data.location_id =
                Number(
                    data.location_id
                );
        }

        if (
            Object.prototype.hasOwnProperty.call(
                data,
                'capacity'
            )
        ) {
            data.capacity =
                String(
                    data.capacity
                ).trim() === ''
                    ? null
                    : Number(
                        data.capacity
                    );
        }

        if (
            Object.prototype.hasOwnProperty.call(
                data,
                'is_active'
            )
        ) {
            data.is_active =
                this.parseBoolean(
                    data.is_active
                );
        }

        return data;
    },

    /**
     * Validate resource form input.
     *
     * @param {Object<string, mixed>} data Form data.
     * @returns {{valid: boolean, errors: Object<string, string[]>}} Validation result.
     */
    validate: function (data) {
        var errors = {};

        if (
            !this.isPositiveInteger(
                data.resource_type_id
            )
        ) {
            this.addError(
                errors,
                'resource_type_id',
                'Resource type is required.'
            );
        }

        if (
            !this.isPositiveInteger(
                data.location_id
            )
        ) {
            this.addError(
                errors,
                'location_id',
                'Location is required.'
            );
        }

        var name =
            typeof data.name === 'string'
                ? data.name.trim()
                : '';

        if (name === '') {
            this.addError(
                errors,
                'name',
                'Name is required.'
            );
        } else if (name.length > 150) {
            this.addError(
                errors,
                'name',
                'Name must not exceed 150 characters.'
            );
        }

        var code =
            typeof data.code === 'string'
                ? data.code.trim()
                : '';

        if (code === '') {
            this.addError(
                errors,
                'code',
                'Code is required.'
            );
        } else if (code.length > 50) {
            this.addError(
                errors,
                'code',
                'Code must not exceed 50 characters.'
            );
        }

        if (
            data.capacity !== null &&
            data.capacity !== undefined &&
            data.capacity !== ''
        ) {
            if (
                !this.isPositiveInteger(
                    data.capacity
                )
            ) {
                this.addError(
                    errors,
                    'capacity',
                    'Capacity must be greater than zero.'
                );
            }
        }

        if (
            typeof data.status !== 'string' ||
            [
                'available',
                'maintenance',
                'inactive'
            ].indexOf(
                data.status
            ) === -1
        ) {
            this.addError(
                errors,
                'status',
                'A valid status is required.'
            );
        }

        return {
            valid:
                Object.keys(errors).length === 0,
            errors: errors
        };
    },

    /**
     * Handle successful resource creation.
     *
     * @param {HTMLFormElement} form Resource form.
     * @param {Object} response API response.
     */
    handleSuccess: function (
        form,
        response
    ) {
        this.setSubmitting(
            form,
            false
        );

        var resource =
            window.App.Core.Response.getData(
                response
            );

        var resourceId =
            resource &&
            typeof resource === 'object'
                ? resource.id
                : null;

        if (
            this.isPositiveInteger(
                resourceId
            )
        ) {
            var pageUrl =
                this.getPageUrl();

            if (pageUrl) {
                window.location.href =
                    pageUrl +
                    '/' +
                    encodeURIComponent(
                        resourceId
                    );

                return;
            }
        }

        this.showAlert(
            'Resource created successfully.',
            'success'
        );

        form.reset();
    },

    /**
     * Handle resource creation failure.
     *
     * @param {HTMLFormElement} form Resource form.
     * @param {Object} response API response.
     */
    handleError: function (
        form,
        response
    ) {
        this.setSubmitting(
            form,
            false
        );

        var errors =
            this.extractValidationErrors(
                response
            );

        if (
            Object.keys(errors).length > 0
        ) {
            this.renderErrors(
                errors
            );
        }

        this.showAlert(
            this.getErrorMessage(
                response
            ) ||
                'Unable to create resource.',
            'danger'
        );
    },

    /**
     * Extract field validation errors.
     *
     * @param {Object} response API response.
     * @returns {Object<string, string[]>} Validation errors.
     */
    extractValidationErrors: function (
        response
    ) {
        var errors = {};

        var raw =
            response &&
            response.raw
                ? response.raw
                : null;

        if (
            raw &&
            raw.errors &&
            typeof raw.errors === 'object'
        ) {
            errors = raw.errors;
        }

        if (
            raw &&
            raw.data &&
            raw.data.errors &&
            typeof raw.data.errors === 'object'
        ) {
            errors =
                raw.data.errors;
        }

        return errors;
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
    },

    /**
     * Render field validation errors.
     *
     * @param {Object<string, string[]>} errors Validation errors.
     */
    renderErrors: function (errors) {
        Object.keys(errors).forEach(
            function (field) {
                var element =
                    document.querySelector(
                        '#resource-form [name="' +
                            this.escapeSelector(
                                field
                            ) +
                            '"]'
                    );

                if (!element) {
                    return;
                }

                element.classList.add(
                    'is-invalid'
                );

                var container =
                    element.parentElement;

                if (!container) {
                    return;
                }

                var feedback =
                    container.querySelector(
                        '.invalid-feedback'
                    );

                if (!feedback) {
                    feedback =
                        document.createElement(
                            'div'
                        );

                    feedback.className =
                        'invalid-feedback';

                    container.appendChild(
                        feedback
                    );
                }

                var messages =
                    Array.isArray(
                        errors[field]
                    )
                        ? errors[field]
                        : [
                            errors[field]
                        ];

                feedback.textContent =
                    messages.join(' ');
            }.bind(this)
        );
    },

    clearErrors: function () {
        var form =
            document.getElementById(
                'resource-form'
            );

        if (!form) {
            return;
        }

        form.querySelectorAll(
            '.is-invalid'
        ).forEach(
            function (element) {
                element.classList.remove(
                    'is-invalid'
                );
            }
        );

        form.querySelectorAll(
            '.invalid-feedback'
        ).forEach(
            function (feedback) {
                feedback.remove();
            }
        );

        this.clearAlert();
    },

    /**
     * Set form submission state.
     *
     * @param {HTMLFormElement} form Resource form.
     * @param {boolean} submitting Whether the form is submitting.
     */
    setSubmitting: function (
        form,
        submitting
    ) {
        this.state.submitting =
            submitting;

        var button =
            form.querySelector(
                '[type="submit"]'
            );

        if (!button) {
            return;
        }

        button.disabled =
            submitting;

        if (submitting) {
            if (
                !button.dataset.originalText
            ) {
                button.dataset.originalText =
                    button.textContent;
            }

            button.textContent =
                'Creating...';

            return;
        }

        button.textContent =
            button.dataset.originalText ||
            'Create Resource';
    },

    getApiUrl: function () {
        var page =
            document.getElementById(
                'resourceFormPage'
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
                'resourceFormPage'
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

    showAlert: function (
        message,
        type
    ) {
        var alert =
            document.getElementById(
                'resource-form-alert'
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
                'resource-form-alert'
            );

        if (!alert) {
            return;
        }

        alert.className = '';
        alert.textContent = '';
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
                    'true' ||
                value.toLowerCase() ===
                    'on'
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

    addError: function (
        errors,
        field,
        message
    ) {
        if (!errors[field]) {
            errors[field] = [];
        }

        errors[field].push(
            message
        );
    },

    escapeSelector: function (value) {
        if (
            window.CSS &&
            typeof window.CSS.escape ===
                'function'
        ) {
            return window.CSS.escape(
                value
            );
        }

        return String(value).replace(
            /([!"#$%&'()*+,./:;<=>?@[\\\]^`{|}~])/g,
            '\\$1'
        );
    }
};

(function () {
    var init =
        function () {
            window.App.Pages.Resources
                .ResourcesForm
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