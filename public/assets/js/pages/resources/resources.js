'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources = window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourceTypesPage = {
    state: {
        page: 1,
        perPage: 10,
        search: '',
        isActive: '',
        requiresApproval: '',
        editingId: null
    },

    elements: {},

    /**
     * Initialize the resource type page.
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
            page: document.getElementById(
                'resourceTypesPage'
            ),
            search: document.getElementById(
                'resourceTypeSearch'
            ),
            status: document.getElementById(
                'resourceTypeStatus'
            ),
            approval: document.getElementById(
                'resourceTypeApproval'
            ),
            reset: document.getElementById(
                'resourceTypeResetFilters'
            ),
            tableBody: document.getElementById(
                'resourceTypeTableBody'
            ),
            tableContainer: document.getElementById(
                'resourceTypeTableContainer'
            ),
            loading: document.getElementById(
                'resourceTypeLoading'
            ),
            empty: document.getElementById(
                'resourceTypeEmpty'
            ),
            pagination: document.getElementById(
                'resourceTypePagination'
            ),
            alert: document.getElementById(
                'resourceTypeAlert'
            ),
            modal: document.getElementById(
                'resourceTypeModal'
            ),
            form: document.getElementById(
                'resourceTypeForm'
            ),
            modalTitle: document.getElementById(
                'resourceTypeModalLabel'
            ),
            id: document.getElementById(
                'resourceTypeId'
            ),
            name: document.getElementById(
                'resourceTypeName'
            ),
            description: document.getElementById(
                'resourceTypeDescription'
            ),
            requiresApproval: document.getElementById(
                'resourceTypeRequiresApproval'
            ),
            isActive: document.getElementById(
                'resourceTypeIsActive'
            ),
            submit: document.getElementById(
                'resourceTypeSubmitButton'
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

        this.elements.approval.addEventListener(
            'change',
            function () {
                self.state.requiresApproval =
                    self.elements.approval.value;

                self.state.page = 1;
                self.load();
            }
        );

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
     * Load resource types from the API.
     */
    load: function () {
        var self = this;

        this.setLoading(true);

        window.App.Pages.Resources.ResourceTypes
            .list({
                page: this.state.page,
                limit: this.state.perPage,
                search: this.state.search,
                is_active: this.parseBooleanFilter(
                    this.state.isActive
                ),
                requires_approval:
                    this.parseBooleanFilter(
                        this.state.requiresApproval
                    )
            })
            .done(function (jqXHR) {
                self.handleSuccess(jqXHR);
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
     * @param {jqXHR} jqXHR AJAX response.
     */
    handleSuccess: function (jqXHR) {
        var self = this;

        window.App.Core.Response.handle(
            jqXHR,
            {
                success: function (response) {
                    var data =
                        response.data || {};

                    var items =
                        Array.isArray(data.items)
                            ? data.items
                            : [];

                    self.render(
                        items,
                        data.meta || {}
                    );
                }
            }
        );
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
     * Render resource type rows and pagination.
     *
     * @param {Array} items Resource type items.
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
     * Create a resource type table row.
     *
     * @param {Object} item Resource type data.
     * @return {HTMLTableRowElement} Table row.
     */
    createRow: function (item) {
        var row = document.createElement('tr');

        var nameCell = document.createElement('td');
        nameCell.textContent = item.name || '—';

        var descriptionCell =
            document.createElement('td');

        descriptionCell.className =
            'resource-type-description';

        descriptionCell.title =
            item.description || '';

        descriptionCell.textContent =
            item.description || '—';

        var approvalCell = document.createElement('td');

        approvalCell.appendChild(
            this.createBadge(
                item.requires_approval
                    ? 'Required'
                    : 'Not required',
                item.requires_approval
                    ? 'text-bg-warning'
                    : 'text-bg-secondary'
            )
        );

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
            'resource-type-actions';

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

        actionsCell.appendChild(actions);

        row.appendChild(nameCell);
        row.appendChild(descriptionCell);
        row.appendChild(approvalCell);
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
            'badge resource-type-badge ' +
            className;

        badge.textContent = text;

        return badge;
    },

    /**
     * Create a resource type action button.
     *
     * @param {string} label Button label.
     * @param {string} action Action name.
     * @param {number|string} id Resource type ID.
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
     * Handle table actions.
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
        }
    },

    /**
     * Load a resource type for editing.
     *
     * @param {number} id Resource type ID.
     */
    openEdit: function (id) {
        var self = this;

        window.App.Pages.Resources.ResourceTypes
            .find(id)
            .done(function (jqXHR) {
                window.App.Core.Response.handle(
                    jqXHR,
                    {
                        success: function (response) {
                            var item =
                                response.data;

                            if (!item) {
                                return;
                            }

                            self.populateForm(item);

                            window.App.Components.Modal.show(
                                self.elements.modal
                            );
                        }
                    }
                );
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Populate the resource type form.
     *
     * @param {Object} item Resource type data.
     */
    populateForm: function (item) {
        this.state.editingId =
            Number(item.id);

        this.elements.id.value =
            item.id || '';

        this.elements.name.value =
            item.name || '';

        this.elements.description.value =
            item.description || '';

        this.elements.requiresApproval.checked =
            Boolean(item.requires_approval);

        this.elements.isActive.checked =
            Boolean(item.is_active);

        this.elements.modalTitle.textContent =
            'Edit Resource Type';

        this.elements.submit.textContent =
            'Update';
    },

    /**
     * Submit the create/update form.
     */
    submitForm: function () {
        var self = this;

        var data = {
            name:
                this.elements.name.value.trim(),

            description:
                this.elements.description.value.trim() ||
                null,

            requires_approval:
                this.elements.requiresApproval.checked,

            is_active:
                this.elements.isActive.checked
        };

        this.setSubmitting(true);

        var request;

        if (this.state.editingId) {
            request =
                window.App.Pages.Resources.ResourceTypes
                    .update(
                        this.state.editingId,
                        data
                    );
        } else {
            request =
                window.App.Pages.Resources.ResourceTypes
                    .create(data);
        }

        request
            .done(function (jqXHR) {
                window.App.Core.Response.handle(
                    jqXHR,
                    {
                        success: function (response) {
                            self.showAlert(
                                response.message ||
                                    'Resource type saved successfully.',
                                'success'
                            );

                            self.hideModal();
                            self.load();
                        },
                        validation: function (response) {
                            self.showAlert(
                                response.message,
                                'danger'
                            );
                        }
                    }
                );
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            })
            .always(function () {
                self.setSubmitting(false);
            });
    },

    /**
     * Change resource type activation status.
     *
     * @param {number} id Resource type ID.
     * @param {boolean} active Target status.
     */
    changeStatus: function (id, active) {
        var self = this;

        var request = active
            ? window.App.Pages.Resources.ResourceTypes
                .activate(id)
            : window.App.Pages.Resources.ResourceTypes
                .deactivate(id);

        request
            .done(function (jqXHR) {
                window.App.Core.Response.handle(
                    jqXHR,
                    {
                        success: function (response) {
                            self.showAlert(
                                response.message ||
                                    'Resource type status updated.',
                                'success'
                            );

                            self.load();
                        }
                    }
                );
            })
            .fail(function (jqXHR) {
                self.handleError(jqXHR);
            });
    },

    /**
     * Reset the resource type form.
     */
    resetForm: function () {
        this.state.editingId = null;

        this.elements.form.reset();
        this.elements.id.value = '';

        this.elements.modalTitle.textContent =
            'Add Resource Type';

        this.elements.submit.textContent =
            'Save';

        this.elements.isActive.checked = true;
    },

    /**
     * Reset resource type filters.
     */
    resetFilters: function () {
        this.state.page = 1;
        this.state.search = '';
        this.state.isActive = '';
        this.state.requiresApproval = '';

        this.elements.search.value = '';
        this.elements.status.value = '';
        this.elements.approval.value = '';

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
     * Hide the resource type modal.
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
        window.App.Pages.Resources.ResourceTypesPage
            .init();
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