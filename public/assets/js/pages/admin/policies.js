'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Admin = window.App.Pages.Admin || {};

window.App.Pages.Admin.Policies = {
    API_BASE: '/api/policies',

    state: {
        page: 1,
        perPage: 20,
        search: '',
        isActive: '',
        editingId: null
    },

    elements: {},

    /**
     * Initialize the policy management page.
     */
    init: function () {
        this.cacheElements();

        if (!this.elements.page) {
            return;
        }

        this.bindEvents();
        this.load();
    },

    /**
     * Cache page elements.
     */
    cacheElements: function () {
        this.elements = {
            page: document.getElementById('policiesPage'),
            search: document.getElementById('policySearch'),
            status: document.getElementById('policyStatus'),
            perPage: document.getElementById('policyPerPage'),
            reset: document.getElementById('policyResetFilters'),
            tableBody: document.getElementById('policyTableBody'),
            tableContainer: document.getElementById(
                'policyTableContainer'
            ),
            loading: document.getElementById('policyLoading'),
            empty: document.getElementById('policyEmpty'),
            pagination: document.getElementById(
                'policyPagination'
            ),
            alert: document.getElementById('policyAlert'),
            modal: document.getElementById('policyModal'),
            form: document.getElementById('policyForm'),
            formAlert: document.getElementById('policyFormAlert'),
            modalTitle: document.getElementById(
                'policyModalLabel'
            ),
            id: document.getElementById('policyId'),
            key: document.getElementById('policyKey'),
            value: document.getElementById('policyValue'),
            description: document.getElementById(
                'policyDescription'
            ),
            isActive: document.getElementById('policyIsActive'),
            submit: document.getElementById(
                'policySubmitButton'
            )
        };
    },

    /**
     * Bind page events.
     */
    bindEvents: function () {
        var self = this;

        this.elements.search.addEventListener(
            'input',
            function () {
                self.state.search =
                    self.elements.search.value.trim();

                self.state.page = 1;
                self.load();
            }
        );

        this.elements.status.addEventListener(
            'change',
            function () {
                self.state.isActive =
                    self.elements.status.value;

                self.state.page = 1;
                self.load();
            }
        );

        if (this.elements.perPage) {
            this.elements.perPage.addEventListener(
                'change',
                function () {
                    var perPage =
                        Number(self.elements.perPage.value);

                    if (
                        !Number.isInteger(perPage) ||
                        perPage < 1
                    ) {
                        return;
                    }

                    self.state.perPage = perPage;
                    self.state.page = 1;
                    self.load();
                }
            );
        }

        this.elements.reset.addEventListener(
            'click',
            function () {
                self.resetFilters();
            }
        );

        this.elements.form.addEventListener(
            'submit',
            function (event) {
                event.preventDefault();
                self.submitForm();
            }
        );

        this.elements.tableBody.addEventListener(
            'click',
            function (event) {
                self.handleTableAction(event);
            }
        );

        this.elements.pagination.addEventListener(
            'click',
            function (event) {
                var button =
                    event.target.closest('[data-page]');

                if (!button) {
                    return;
                }

                event.preventDefault();

                var page = Number(
                    button.getAttribute('data-page')
                );

                if (
                    !Number.isInteger(page) ||
                    page < 1
                ) {
                    return;
                }

                self.state.page = page;
                self.load();
            }
        );

        this.elements.modal.addEventListener(
            'hidden.bs.modal',
            function () {
                self.resetForm();
            }
        );
    },

    /**
     * Resolve the policy API base URL.
     *
     * @return {string} Policy API base URL.
     */
    getApiBase: function () {
        var page = this.elements.page;

        if (
            page &&
            page.dataset &&
            typeof page.dataset.apiUrl === 'string' &&
            page.dataset.apiUrl.trim() !== ''
        ) {
            return page.dataset.apiUrl.replace(
                /\/+$/,
                ''
            );
        }

        return this.API_BASE;
    },

    /**
     * Load policies from the API.
     */
    load: function () {
        var self = this;

        this.setLoading(true);

        this.request(
            'GET',
            this.getApiBase(),
            {
                data: {
                    page: this.state.page,
                    limit: this.state.perPage,
                    search: this.state.search,
                    is_active:
                        this.parseBooleanFilter(
                            this.state.isActive
                        )
                }
            }
        )
            .done(function (response) {
                self.handleSuccess(response);
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            })
            .always(function () {
                self.setLoading(false);
            });
    },

    /**
     * Handle a successful list response.
     *
     * @param {Object} response API response.
     */
    handleSuccess: function (response) {
        var items =
            Array.isArray(response.data)
                ? response.data
                : [];

        var meta =
            response.meta || {};

        this.render(items, meta);
    },

    /**
     * Handle an API error.
     *
     * @param {jqXHR} jqXHR AJAX response.
     */
    handleError: function (jqXHR) {
        var self = this;

        window.App.Core.Response.handle(
            jqXHR,
            {
                validation: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                authentication: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                authorization: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                not_found: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                conflict: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                server: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                network: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                },

                unknown: function (response) {
                    self.showAlert(
                        response.message,
                        'danger'
                    );
                }
            }
        );
    },

    /**
     * Render policy rows and pagination.
     *
     * @param {Array} items Policy items.
     * @param {Object} meta Pagination metadata.
     */
    render: function (items, meta) {
        var self = this;

        this.elements.tableBody.innerHTML = '';

        if (!items.length) {
            this.elements.tableContainer.classList.add(
                'd-none'
            );

            this.elements.empty.classList.remove(
                'd-none'
            );
        } else {
            this.elements.tableContainer.classList.remove(
                'd-none'
            );

            this.elements.empty.classList.add(
                'd-none'
            );

            items.forEach(function (item) {
                self.elements.tableBody.appendChild(
                    self.createRow(item)
                );
            });
        }

        this.renderPagination(meta);
    },

    /**
     * Create a policy table row.
     *
     * @param {Object} item Policy data.
     * @return {HTMLTableRowElement} Table row.
     */
    createRow: function (item) {
        var row = document.createElement('tr');

        var keyCell = document.createElement('td');
        keyCell.className = 'fw-semibold';
        keyCell.textContent =
            item.policy_key || '—';

        var valueCell = document.createElement('td');
        valueCell.textContent =
            item.policy_value || '—';

        var descriptionCell =
            document.createElement('td');

        descriptionCell.textContent =
            item.description || '—';

        descriptionCell.title =
            item.description || '';

        var statusCell = document.createElement('td');

        statusCell.appendChild(
            this.createBadge(
                item.is_active
                    ? 'Active'
                    : 'Inactive',
                item.is_active
                    ? 'text-bg-success'
                    : 'text-bg-secondary'
            )
        );

        var actionsCell = document.createElement('td');
        actionsCell.className = 'text-end';

        var actions = document.createElement('div');

        actions.className =
            'd-flex flex-wrap justify-content-end gap-2';

        actions.appendChild(
            this.createActionButton(
                'Edit',
                'edit',
                item.id,
                'btn-outline-primary'
            )
        );

        actions.appendChild(
            this.createActionButton(
                item.is_active
                    ? 'Deactivate'
                    : 'Activate',
                item.is_active
                    ? 'deactivate'
                    : 'activate',
                item.id,
                item.is_active
                    ? 'btn-outline-danger'
                    : 'btn-outline-success'
            )
        );

        actions.appendChild(
            this.createActionButton(
                'Delete',
                'delete',
                item.id,
                'btn-outline-danger'
            )
        );

        actionsCell.appendChild(actions);

        row.appendChild(keyCell);
        row.appendChild(valueCell);
        row.appendChild(descriptionCell);
        row.appendChild(statusCell);
        row.appendChild(actionsCell);

        return row;
    },

    /**
     * Create a status badge.
     *
     * @param {string} text Badge text.
     * @param {string} className Bootstrap badge class.
     * @return {HTMLSpanElement} Badge element.
     */
    createBadge: function (text, className) {
        var badge = document.createElement('span');

        badge.className =
            'badge ' + className;

        badge.textContent = text;

        return badge;
    },

    /**
     * Create a policy action button.
     *
     * @param {string} label Button label.
     * @param {string} action Action name.
     * @param {number|string} id Policy ID.
     * @param {string} className Bootstrap button class.
     * @return {HTMLButtonElement} Button element.
     */
    createActionButton: function (
        label,
        action,
        id,
        className
    ) {
        var button =
            document.createElement('button');

        button.type = 'button';
        button.className =
            'btn btn-sm ' + className;

        button.dataset.action = action;
        button.dataset.id = String(id);
        button.textContent = label;

        return button;
    },

    /**
     * Handle policy table actions.
     *
     * @param {MouseEvent} event Click event.
     */
    handleTableAction: function (event) {
        var button =
            event.target.closest(
                '[data-action][data-id]'
            );

        if (!button) {
            return;
        }

        var action =
            button.getAttribute('data-action');

        var id = Number(
            button.getAttribute('data-id')
        );

        if (
            !Number.isInteger(id) ||
            id < 1
        ) {
            return;
        }

        if (action === 'edit') {
            this.openEdit(id);
            return;
        }

        if (action === 'activate') {
            this.changeStatus(id, true);
            return;
        }

        if (action === 'deactivate') {
            this.changeStatus(id, false);
            return;
        }

        if (action === 'delete') {
            this.delete(id);
        }
    },

    /**
     * Load a policy for editing.
     *
     * @param {number} id Policy ID.
     */
    openEdit: function (id) {
        var self = this;

        this.request(
            'GET',
            this.buildUrl(id)
        )
            .done(function (response) {
                var item = response.data;

                if (!item) {
                    return;
                }

                self.populateForm(item);

                window.App.Components.Modal.show(
                    self.elements.modal
                );
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Populate the policy form.
     *
     * @param {Object} item Policy data.
     */
    populateForm: function (item) {
        this.state.editingId =
            Number(item.id);

        this.elements.id.value =
            item.id || '';

        this.elements.key.value =
            item.policy_key || '';

        this.elements.value.value =
            item.policy_value || '';

        this.elements.description.value =
            item.description || '';

        this.elements.isActive.checked =
            Boolean(item.is_active);

        this.elements.modalTitle.textContent =
            'Edit Policy';

        this.elements.submit.textContent =
            'Update';
    },

    /**
     * Submit the policy create/update form.
     */
    submitForm: function () {
        var self = this;

        this.clearFormErrors();
        this.elements.formAlert.innerHTML = '';

        var data = {
            policy_key:
                this.elements.key.value.trim(),

            policy_value:
                this.elements.value.value.trim(),

            description:
                this.elements.description.value.trim() ||
                null,

            is_active:
                this.elements.isActive.checked
        };

        this.setSubmitting(true);

        var request;

        if (this.state.editingId) {
            request = this.request(
                'PUT',
                this.buildUrl(
                    this.state.editingId
                ),
                {
                    data: data
                }
            );
        } else {
            request = this.request(
                'POST',
                this.getApiBase(),
                {
                    data: data
                }
            );
        }

        request
            .done(function (response) {
                self.handleMutationSuccess(response);
            })
            .fail(function (jqXHR) {
                self.handleFormError(jqXHR);
            })
            .always(function () {
                self.setSubmitting(false);
            });
    },

    /**
     * Handle a successful policy mutation.
     *
     * @param {Object} response API response.
     */
    handleMutationSuccess: function (response) {
        this.showAlert(
            response.message ||
                'Policy saved successfully.',
            'success'
        );

        this.hideModal();
        this.load();
    },

    /**
     * Change policy activation status.
     *
     * @param {number} id Policy ID.
     * @param {boolean} active Target status.
     */
    changeStatus: function (id, active) {
        var self = this;

        this.request(
            'PATCH',
            this.buildActionUrl(
                id,
                active
                    ? 'activate'
                    : 'deactivate'
            )
        )
            .done(function (response) {
                self.showAlert(
                    response.message ||
                        'Policy status updated.',
                    'success'
                );

                self.load();
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Delete a policy.
     *
     * @param {number} id Policy ID.
     */
    delete: function (id) {
        var self = this;

        if (
            !window.confirm(
                'Delete this policy? This action cannot be undone.'
            )
        ) {
            return;
        }

        this.request(
            'DELETE',
            this.buildUrl(id)
        )
            .done(function (response) {
                self.showAlert(
                    response.message ||
                        'Policy deleted successfully.',
                    'success'
                );

                self.load();
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Handle form-specific errors.
     *
     * @param {jqXHR} jqXHR AJAX response.
     */
    handleFormError: function (jqXHR) {
        var self = this;

        window.App.Core.Response.handle(
            jqXHR,
            {
                validation: function (response) {
                    self.showFormErrors(response);
                },

                conflict: function (response) {
                    self.showFormAlert(
                        response.message,
                        'danger'
                    );
                },

                authentication: function (response) {
                    self.showFormAlert(
                        response.message,
                        'danger'
                    );
                },

                authorization: function (response) {
                    self.showFormAlert(
                        response.message,
                        'danger'
                    );
                },

                server: function (response) {
                    self.showFormAlert(
                        response.message,
                        'danger'
                    );
                },

                unknown: function (response) {
                    self.showFormAlert(
                        response.message,
                        'danger'
                    );
                }
            }
        );
    },

    /**
     * Display validation errors returned by the API.
     *
     * @param {Object} response API response.
     */
    showFormErrors: function (response) {
        this.clearFormErrors();

        var errors =
            response.errors || {};

        Object.keys(errors).forEach(
            function (field) {
                var element =
                    document.querySelector(
                        '[data-field-error="' +
                        field +
                        '"]'
                    );

                if (!element) {
                    return;
                }

                var message = errors[field];

                if (Array.isArray(message)) {
                    message = message.join(' ');
                }

                element.textContent =
                    String(message);

                element.classList.add('d-block');
            }
        );

        this.showFormAlert(
            response.message ||
                'Please correct the highlighted fields.',
            'danger'
        );
    },

    /**
     * Clear validation errors.
     */
    clearFormErrors: function () {
        var errors =
            this.elements.form.querySelectorAll(
                '[data-field-error]'
            );

        errors.forEach(function (element) {
            element.textContent = '';
            element.classList.remove('d-block');
        });
    },

    /**
     * Reset the policy form.
     */
    resetForm: function () {
        this.state.editingId = null;

        this.elements.form.reset();
        this.elements.id.value = '';
        this.elements.isActive.checked = true;

        this.clearFormErrors();
        this.elements.formAlert.innerHTML = '';

        this.elements.modalTitle.textContent =
            'Add Policy';

        this.elements.submit.textContent =
            'Save';
    },

    /**
     * Reset policy filters.
     */
    resetFilters: function () {
        this.state.page = 1;
        this.state.search = '';
        this.state.isActive = '';

        this.elements.search.value = '';
        this.elements.status.value = '';

        this.load();
    },

    /**
     * Render pagination controls.
     *
     * @param {Object} meta Pagination metadata.
     */
    renderPagination: function (meta) {
        this.elements.pagination.innerHTML = '';

        var totalPages = Number(
            meta.total_pages || 1
        );

        var currentPage = Number(
            meta.page || this.state.page
        );

        if (totalPages <= 1) {
            return;
        }

        var pagination =
            document.createElement('ul');

        pagination.className =
            'pagination justify-content-end mb-0';

        for (
            var page = 1;
            page <= totalPages;
            page++
        ) {
            var item =
                document.createElement('li');

            item.className =
                'page-item' +
                (
                    page === currentPage
                        ? ' active'
                        : ''
                );

            var link =
                document.createElement('a');

            link.href = '#';
            link.className = 'page-link';
            link.dataset.page = String(page);
            link.textContent = String(page);

            item.appendChild(link);
            pagination.appendChild(item);
        }

        this.elements.pagination.appendChild(
            pagination
        );
    },

    /**
     * Convert a select filter to a boolean.
     *
     * @param {string} value Filter value.
     * @return {boolean|undefined} Parsed value.
     */
    parseBooleanFilter: function (value) {
        if (value === 'true') {
            return true;
        }

        if (value === 'false') {
            return false;
        }

        return undefined;
    },

    /**
     * Build a policy URL.
     *
     * @param {number|string} id Policy ID.
     * @return {string} Policy URL.
     */
    buildUrl: function (id) {
        if (
            !Number.isInteger(Number(id)) ||
            Number(id) < 1
        ) {
            throw new Error(
                'Policy ID must be a positive integer.'
            );
        }

        return (
            this.getApiBase() +
            '/' +
            encodeURIComponent(id)
        );
    },

    /**
     * Build a policy action URL.
     *
     * @param {number|string} id Policy ID.
     * @param {string} action Policy action.
     * @return {string} Policy action URL.
     */
    buildActionUrl: function (id, action) {
        if (
            typeof action !== 'string' ||
            action.trim() === ''
        ) {
            throw new Error(
                'Policy action is required.'
            );
        }

        return (
            this.buildUrl(id) +
            '/' +
            encodeURIComponent(action)
        );
    },

    /**
     * Execute an AJAX request.
     *
     * @param {string} method HTTP method.
     * @param {string} url Request URL.
     * @param {Object} options AJAX options.
     * @return {jqXHR} AJAX request.
     */
    request: function (method, url, options) {
        options = options || {};
        options.method = method;
        options.url = url;

        return window.App.Core.Ajax.request(options);
    },

    /**
     * Set page loading state.
     *
     * @param {boolean} loading Loading state.
     */
    setLoading: function (loading) {
        this.elements.loading.classList.toggle(
            'd-none',
            !loading
        );
    },

    /**
     * Set form submitting state.
     *
     * @param {boolean} submitting Submitting state.
     */
    setSubmitting: function (submitting) {
        this.elements.submit.disabled =
            submitting;

        this.elements.submit.textContent =
            submitting
                ? 'Saving...'
                : (
                    this.state.editingId
                        ? 'Update'
                        : 'Save'
                );
    },

    /**
     * Hide the policy modal.
     */
    hideModal: function () {
        var instance =
            window.App.Components.Modal.getInstance(
                this.elements.modal
            );

        if (instance) {
            instance.hide();
        }
    },

    /**
     * Display a page alert.
     *
     * @param {string} message Alert message.
     * @param {string} type Alert type.
     */
    showAlert: function (message, type) {
        this.elements.alert.innerHTML =
            window.App.Components.Alert.create(
                message,
                type
            );
    },

    /**
     * Display a form alert.
     *
     * @param {string} message Alert message.
     * @param {string} type Alert type.
     */
    showFormAlert: function (message, type) {
        this.elements.formAlert.innerHTML =
            window.App.Components.Alert.create(
                message,
                type
            );
    }
};

(function () {
    var init = function () {
        window.App.Pages.Admin.Policies.init();
    };

    if (
        window.App.Core &&
        typeof window.App.Core.ready === 'function'
    ) {
        window.App.Core.ready(init);
        return;
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            init
        );

        return;
    }

    init();
})();