'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Policies = window.App.Pages.Policies || {};

window.App.Pages.Policies.Page = {
    state: {
        page: 1,
        perPage: 10,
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

        if (this.elements.search) {
            this.elements.search.addEventListener(
                'input',
                function () {
                    self.state.search =
                        self.elements.search.value.trim();

                    self.state.page = 1;
                    self.load();
                }
            );
        }

        if (this.elements.status) {
            this.elements.status.addEventListener(
                'change',
                function () {
                    self.state.isActive =
                        self.elements.status.value;

                    self.state.page = 1;
                    self.load();
                }
            );
        }

        if (this.elements.reset) {
            this.elements.reset.addEventListener(
                'click',
                function () {
                    self.resetFilters();
                }
            );
        }

        if (this.elements.form) {
            this.elements.form.addEventListener(
                'submit',
                function (event) {
                    event.preventDefault();
                    self.submitForm();
                }
            );
        }

        if (this.elements.tableBody) {
            this.elements.tableBody.addEventListener(
                'click',
                function (event) {
                    self.handleTableAction(event);
                }
            );
        }

        if (this.elements.pagination) {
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
        }

        if (this.elements.modal) {
            this.elements.modal.addEventListener(
                'hidden.bs.modal',
                function () {
                    self.resetForm();
                }
            );
        }
    },

    /**
     * Load policies from the API.
     */
    load: function () {
        var self = this;

        this.setLoading(true);

        window.App.Pages.Policies.Api
            .list({
                page: this.state.page,
                limit: this.state.perPage,
                search: this.state.search,
                is_active: this.parseBooleanFilter(
                    this.state.isActive
                )
            })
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
     * Handle a successful API response.
     *
     * @param {Object} response API response data.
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
        keyCell.className = 'font-monospace';
        keyCell.textContent = item.policy_key || '—';

        var valueCell = document.createElement('td');
        valueCell.className = 'policy-value';
        valueCell.title = item.policy_value || '';
        valueCell.textContent = item.policy_value || '—';

        var descriptionCell =
            document.createElement('td');

        descriptionCell.className =
            'policy-description';

        descriptionCell.title =
            item.description || '';

        descriptionCell.textContent =
            item.description || '—';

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
        actions.className = 'policy-actions';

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
            this.deletePolicy(id);
        }
    },

    /**
     * Load a policy for editing.
     *
     * @param {number} id Policy ID.
     */
    openEdit: function (id) {
        var self = this;

        window.App.Pages.Policies.Api
            .find(id)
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
     * Submit the create/update form.
     */
    submitForm: function () {
        var self = this;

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
            request =
                window.App.Pages.Policies.Api
                    .update(
                        this.state.editingId,
                        data
                    );
        } else {
            request =
                window.App.Pages.Policies.Api
                    .create(data);
        }

        request
            .done(function (response) {
                self.handleMutationSuccess(response);
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            })
            .always(function () {
                self.setSubmitting(false);
            });
    },

    /**
     * Handle a successful create/update response.
     *
     * @param {Object} response API response data.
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

        var request = active
            ? window.App.Pages.Policies.Api
                .activate(id)
            : window.App.Pages.Policies.Api
                .deactivate(id);

        request
            .done(function (response) {
                self.handleStatusSuccess(response);
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Handle a successful status change response.
     *
     * @param {Object} response API response data.
     */
    handleStatusSuccess: function (response) {
        this.showAlert(
            response.message ||
                'Policy status updated.',
            'success'
        );

        this.load();
    },

    /**
     * Delete a policy.
     *
     * @param {number} id Policy ID.
     */
    deletePolicy: function (id) {
        var self = this;

        if (
            !window.confirm(
                'Are you sure you want to delete this policy?'
            )
        ) {
            return;
        }

        window.App.Pages.Policies.Api
            .remove(id)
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
     * Reset the policy form.
     */
    resetForm: function () {
        this.state.editingId = null;

        this.elements.form.reset();
        this.elements.id.value = '';

        this.elements.modalTitle.textContent =
            'Add Policy';

        this.elements.submit.textContent =
            'Save';

        this.elements.isActive.checked = true;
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
     * Set page loading state.
     *
     * @param {boolean} loading Loading state.
     */
    setLoading: function (loading) {
        if (!this.elements.loading) {
            return;
        }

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
        if (!this.elements.submit) {
            return;
        }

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
    }
};

(function () {
    var init = function () {
        window.App.Pages.Policies.Page.init();
    };

    if (
        window.App.Core &&
        typeof window.App.Core.ready === 'function'
    ) {
        window.App.Core.ready(init);
        return;
    }

    if (
        document.readyState === 'loading'
    ) {
        document.addEventListener(
            'DOMContentLoaded',
            init
        );

        return;
    }

    init();
})();