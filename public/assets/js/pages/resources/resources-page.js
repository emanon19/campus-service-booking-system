'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourcePage = {
    state: {
        page: 1,
        perPage: 20,
        search: '',
        resource_type_id: '',
        location_id: '',
        status: '',
        is_active: ''
    },

    init: function () {
        var page =
            document.getElementById('resourcesPage');

        if (!page) {
            return;
        }

        this.bindEvents();
        this.load();
    },

    bindEvents: function () {
        var self = this;

        var form =
            document.getElementById(
                'resource-search-form'
            );

        if (form) {
            form.addEventListener(
                'submit',
                function (event) {
                    event.preventDefault();

                    self.state.page = 1;
                    self.readFilters();
                    self.load();
                }
            );
        }

        var resetButton =
            document.getElementById(
                'resource-reset-search'
            );

        if (resetButton) {
            resetButton.addEventListener(
                'click',
                function () {
                    self.resetFilters();
                }
            );
        }
    },

    readFilters: function () {
        this.state.search =
            this.getValue('resource-search');

        this.state.resource_type_id =
            this.getValue(
                'resource-type-filter'
            );

        this.state.location_id =
            this.getValue(
                'resource-location-filter'
            );

        this.state.status =
            this.getValue(
                'resource-status-filter'
            );

        this.state.is_active =
            this.getValue(
                'resource-active-filter'
            );
    },

    resetFilters: function () {
        var form =
            document.getElementById(
                'resource-search-form'
            );

        if (form) {
            form.reset();
        }

        this.state.page = 1;
        this.state.search = '';
        this.state.resource_type_id = '';
        this.state.location_id = '';
        this.state.status = '';
        this.state.is_active = '';

        this.load();
    },

    load: function () {
        var params = {
            search: this.state.search,
            resource_type_id:
                this.state.resource_type_id,
            location_id:
                this.state.location_id,
            status: this.state.status,
            is_active:
                this.parseBoolean(
                    this.state.is_active
                ),
            limit: this.state.perPage,
            offset:
                (this.state.page - 1) *
                this.state.perPage
        };

        var request =
            window.App.Pages.Resources.Resources.list(
                params
            );

        window.App.Pages.Resources.Resources.handle(
            request,
            {
                success: this.handleSuccess.bind(this),
                validation:
                    this.handleError.bind(this),
                authentication:
                    this.handleError.bind(this),
                authorization:
                    this.handleError.bind(this),
                notFound:
                    this.handleError.bind(this),
                conflict:
                    this.handleError.bind(this),
                server:
                    this.handleError.bind(this),
                network:
                    this.handleError.bind(this),
                error:
                    this.handleError.bind(this)
            }
        );
    },

    handleSuccess: function (response) {
        var data =
            window.App.Core.Response.getData(
                response
            ) || {};

        var items =
            Array.isArray(data.items)
                ? data.items
                : [];

        this.renderRows(items);
        this.renderPagination(
            Number(data.total || 0)
        );
    },

    handleError: function (error) {
        var message =
            window.App.Core.Response.getErrorMessage(
                error
            ) || 'Unable to load resources.';

        var alert =
            document.getElementById(
                'resource-list-alert'
            );

        if (alert) {
            alert.className =
                'alert alert-danger mb-3';
            alert.textContent = message;
        }
    },

    renderRows: function (items) {
        var tbody =
            document.getElementById(
                'resource-table-body'
            );

        if (!tbody) {
            return;
        }

        if (items.length === 0) {
            tbody.innerHTML =
                '<tr>' +
                '<td colspan="8" ' +
                'class="text-center py-5 text-muted">' +
                'No resources found.' +
                '</td>' +
                '</tr>';

            return;
        }

        tbody.innerHTML = items.map(
            function (resource) {
                return (
                    '<tr>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.code
                    ) +
                    '</td>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.name
                    ) +
                    '</td>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.resource_type_id
                    ) +
                    '</td>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.location_id
                    ) +
                    '</td>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.capacity ??
                        '—'
                    ) +
                    '</td>' +
                    '<td>' +
                    this.escapeHtml(
                        resource.status
                    ) +
                    '</td>' +
                    '<td>' +
                    (
                        resource.is_active
                            ? 'Yes'
                            : 'No'
                    ) +
                    '</td>' +
                    '<td class="text-end">' +
                    '<a href="' +
                    '/resources/' +
                    encodeURIComponent(
                        resource.id
                    ) +
                    '" class="btn btn-sm ' +
                    'btn-outline-primary">' +
                    'View' +
                    '</a>' +
                    '</td>' +
                    '</tr>'
                );
            }.bind(this)
        ).join('');
    },

    renderPagination: function (total) {
        var container =
            document.getElementById(
                'resource-pagination'
            );

        if (!container) {
            return;
        }

        var totalPages =
            Math.ceil(
                total / this.state.perPage
            );

        if (totalPages <= 1) {
            container.innerHTML = '';
            return;
        }

        var html =
            '<nav aria-label="Resource pages">' +
            '<ul class="pagination justify-content-center">';

        for (
            var page = 1;
            page <= totalPages;
            page++
        ) {
            html +=
                '<li class="page-item' +
                (
                    page === this.state.page
                        ? ' active'
                        : ''
                ) +
                '">' +
                '<button type="button" ' +
                'class="page-link" ' +
                'data-resource-page="' +
                page +
                '">' +
                page +
                '</button>' +
                '</li>';
        }

        html +=
            '</ul>' +
            '</nav>';

        container.innerHTML = html;

        var self = this;

        container
            .querySelectorAll(
                '[data-resource-page]'
            )
            .forEach(function (button) {
                button.addEventListener(
                    'click',
                    function () {
                        self.state.page =
                            Number(
                                button.dataset
                                    .resourcePage
                            );

                        self.load();
                    }
                );
            });
    },

    getValue: function (id) {
        var element =
            document.getElementById(id);

        return element
            ? element.value.trim()
            : '';
    },

    parseBoolean: function (value) {
        if (value === 'true') {
            return true;
        }

        if (value === 'false') {
            return false;
        }

        return undefined;
    },

    escapeHtml: function (value) {
        var element =
            document.createElement('div');

        element.textContent =
            value === null ||
            value === undefined
                ? ''
                : String(value);

        return element.innerHTML;
    }
};

if (
    window.App.Core &&
    typeof window.App.Core.ready === 'function'
) {
    window.App.Core.ready(function () {
        window.App.Pages.Resources.ResourcePage.init();
    });
} else {
    document.addEventListener(
        'DOMContentLoaded',
        function () {
            window.App.Pages.Resources.ResourcePage.init();
        }
    );
}