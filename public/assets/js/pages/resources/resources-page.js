'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources =
    window.App.Pages.Resources || {};

window.App.Pages.Resources.ResourcesPage = {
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
        this.loadFilterOptions();
        this.load();
    },

    bindEvents: function () {
        var form =
            document.getElementById(
                'resource-search-form'
            );

        if (form) {
            form.addEventListener(
                'submit',
                function (event) {
                    event.preventDefault();
                    this.applyFilters();
                }.bind(this)
            );
        }

        var resetButton =
            document.getElementById(
                'resource-search-reset'
            );

        if (resetButton) {
            resetButton.addEventListener(
                'click',
                function () {
                    this.resetFilters();
                }.bind(this)
            );
        }
    },

    applyFilters: function () {
        this.state.search =
            this.getValue('resource-search');

        this.state.resource_type_id =
            this.getValue('resource-type-filter');

        this.state.location_id =
            this.getValue('resource-location-filter');

        this.state.status =
            this.getValue('resource-status-filter');

        this.state.is_active =
            this.getValue('resource-active-filter');

        this.state.page = 1;

        this.load();
    },

    resetFilters: function () {
        var form =
            document.getElementById(
                'resource-search-form'
            );

        if (form) {
            form.reset();
        }

        this.state.search = '';
        this.state.resource_type_id = '';
        this.state.location_id = '';
        this.state.status = '';
        this.state.is_active = '';
        this.state.page = 1;

        this.load();
    },

    loadFilterOptions: function () {
        var page =
            document.getElementById(
                'resourcesPage'
            );

        if (
            !page ||
            !page.dataset ||
            typeof page.dataset.apiUrl !== 'string' ||
            page.dataset.apiUrl.trim() === ''
        ) {
            return;
        }

        var resourcesApiUrl =
            page.dataset.apiUrl.replace(
                /\/+$/,
                ''
            );

        var apiRoot =
            resourcesApiUrl.replace(
                /\/api\/resources$/,
                ''
            );

        var resourceTypesRequest =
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
            resourceTypesRequest,
            {
                success:
                    this.handleResourceTypesLoaded.bind(
                        this
                    ),
                error:
                    this.handleFilterOptionsError.bind(
                        this
                    ),
                network:
                    this.handleFilterOptionsError.bind(
                        this
                    )
            }
        );

        var locationsRequest =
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
            locationsRequest,
            {
                success:
                    this.handleLocationsLoaded.bind(
                        this
                    ),
                error:
                    this.handleFilterOptionsError.bind(
                        this
                    ),
                network:
                    this.handleFilterOptionsError.bind(
                        this
                    )
            }
        );
    },

    handleResourceTypesLoaded: function (response) {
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
                'resource-type-filter'
            );

        if (!select) {
            return;
        }

        items.forEach(
            function (resourceType) {
                if (
                    !resourceType ||
                    !this.isValidId(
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
                    String(resourceType.id);

                option.textContent =
                    resourceType.name || '';

                select.appendChild(option);
            }.bind(this)
        );
    },

    handleLocationsLoaded: function (response) {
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
                'resource-location-filter'
            );

        if (!select) {
            return;
        }

        items.forEach(
            function (location) {
                if (
                    !location ||
                    !this.isValidId(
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
                    String(location.id);

                option.textContent =
                    location.name || '';

                select.appendChild(option);
            }.bind(this)
        );
    },

    handleFilterOptionsError: function () {
        this.showAlert(
            'Unable to load resource filter options.',
            'warning'
        );
    },

    load: function () {
        this.showLoading();

        var params = {
            page: this.state.page,
            limit: this.state.perPage
        };

        if (this.state.search !== '') {
            params.search = this.state.search;
        }

        if (this.state.resource_type_id !== '') {
            params.resource_type_id =
                this.state.resource_type_id;
        }

        if (this.state.location_id !== '') {
            params.location_id =
                this.state.location_id;
        }

        if (this.state.status !== '') {
            params.status = this.state.status;
        }

        if (this.state.is_active !== '') {
            params.is_active =
                this.parseBoolean(
                    this.state.is_active
                );
        }

        var request =
            window.App.Pages.Resources.Resources.list(
                params
            );

        window.App.Pages.Resources.Resources.handle(
            request,
            {
                success:
                    this.handleSuccess.bind(this),
                error:
                    this.handleError.bind(this),
                network:
                    this.handleError.bind(this)
            }
        );
    },

    handleSuccess: function (response) {
        var data =
            window.App.Core.Response.getData(
                response
            );

        var items =
            Array.isArray(data)
                ? data
                : [];

        var total =
            Number.isInteger(
                response.raw?.meta?.total
            )
                ? response.raw.meta.total
                : 0;

        this.renderRows(items);
        this.renderPagination(total);

        this.clearAlert();
    },

    handleError: function (jqXHR) {
        var message =
            window.App.Core.Response.getErrorMessage(
                jqXHR
            );

        this.showAlert(
            message ||
            'Unable to load resources.',
            'danger'
        );

        this.renderRows([]);
        this.renderPagination(0);
    },

    renderRows: function (resources) {
        var body =
            document.getElementById(
                'resource-table-body'
            );

        if (!body) {
            return;
        }

        if (resources.length === 0) {
            body.innerHTML =
                '<tr data-resource-state="empty">' +
                '<td colspan="9" ' +
                'class="text-center py-5 text-muted">' +
                'No resources found.' +
                '</td>' +
                '</tr>';

            return;
        }

        body.innerHTML =
            resources.map(
                function (resource) {
                    return this.renderRow(
                        resource
                    );
                }.bind(this)
            ).join('');
    },

    renderRow: function (resource) {
        var id =
            this.getValueFromObject(
                resource,
                'id'
            );

        var code =
            this.getValueFromObject(
                resource,
                'code'
            );

        var name =
            this.getValueFromObject(
                resource,
                'name'
            );

        var resourceTypeId =
            this.getValueFromObject(
                resource,
                'resource_type_id'
            );

        var locationId =
            this.getValueFromObject(
                resource,
                'location_id'
            );

        var capacity =
            this.getValueFromObject(
                resource,
                'capacity'
            );

        var status =
            this.getValueFromObject(
                resource,
                'status'
            );

        var isActive =
            this.getValueFromObject(
                resource,
                'is_active'
            );

        var availability =
            this.getAvailabilityStatus(
                resource
            );

        var viewUrl =
            this.buildViewUrl(id);

        return (
            '<tr data-resource-id="' +
            this.escapeHtml(id) +
            '">' +
            '<td>' +
            this.escapeHtml(code) +
            '</td>' +
            '<td>' +
            this.escapeHtml(name) +
            '</td>' +
            '<td>' +
            this.escapeHtml(resourceTypeId) +
            '</td>' +
            '<td>' +
            this.escapeHtml(locationId) +
            '</td>' +
            '<td>' +
            this.escapeHtml(
                capacity === null ||
                capacity === undefined ||
                capacity === ''
                    ? '—'
                    : capacity
            ) +
            '</td>' +
            '<td>' +
            this.renderStatusBadge(
                status
            ) +
            '</td>' +
            '<td>' +
            this.renderActiveBadge(
                isActive
            ) +
            '</td>' +
            '<td>' +
            this.renderAvailabilityBadge(
                availability
            ) +
            '</td>' +
            '<td class="text-end">' +
            '<a href="' +
            this.escapeHtml(viewUrl) +
            '" ' +
            'class="btn btn-sm ' +
            'btn-outline-primary">' +
            'View' +
            '</a>' +
            '</td>' +
            '</tr>'
        );
    },

    getAvailabilityStatus: function (resource) {
        var status =
            String(
                this.getValueFromObject(
                    resource,
                    'status'
                ) || ''
            ).toLowerCase();

        var isActive =
            this.parseBoolean(
                this.getValueFromObject(
                    resource,
                    'is_active'
                )
            );

        if (!isActive) {
            return 'inactive';
        }

        if (status === 'maintenance') {
            return 'maintenance';
        }

        if (status !== 'available') {
            return 'unavailable';
        }

        return 'available';
    },

    renderAvailabilityBadge: function (
        availability
    ) {
        var labels = {
            available: 'Available',
            maintenance: 'Maintenance',
            inactive: 'Inactive',
            unavailable: 'Unavailable'
        };

        var classes = {
            available: 'text-bg-success',
            maintenance: 'text-bg-warning',
            inactive: 'text-bg-secondary',
            unavailable: 'text-bg-danger'
        };

        var label =
            labels[availability] ||
            'Unavailable';

        var badgeClass =
            classes[availability] ||
            'text-bg-danger';

        return (
            '<span class="badge rounded-pill ' +
            badgeClass +
            '">' +
            '<span class="visually-hidden">' +
            'Availability: ' +
            '</span>' +
            this.escapeHtml(label) +
            '</span>'
        );
    },

    renderStatusBadge: function (status) {
        var normalized =
            String(
                status || ''
            ).toLowerCase();

        var labels = {
            available: 'Available',
            maintenance: 'Maintenance',
            inactive: 'Inactive'
        };

        var classes = {
            available: 'text-bg-success',
            maintenance: 'text-bg-warning',
            inactive: 'text-bg-secondary'
        };

        var label =
            labels[normalized] ||
            (status || 'Unknown');

        var badgeClass =
            classes[normalized] ||
            'text-bg-secondary';

        return (
            '<span class="badge rounded-pill ' +
            badgeClass +
            '">' +
            this.escapeHtml(label) +
            '</span>'
        );
    },

    renderActiveBadge: function (value) {
        var active =
            this.parseBoolean(value);

        return (
            '<span class="badge rounded-pill ' +
            (
                active
                    ? 'text-bg-success'
                    : 'text-bg-secondary'
            ) +
            '">' +
            (
                active
                    ? 'Active'
                    : 'Inactive'
            ) +
            '</span>'
        );
    },

    buildViewUrl: function (id) {
        if (!this.isValidId(id)) {
            return '#';
        }

        var page =
            document.getElementById(
                'resourcesPage'
            );

        if (
            !page ||
            !page.dataset ||
            typeof page.dataset.pageUrl !==
                'string' ||
            page.dataset.pageUrl.trim() === ''
        ) {
            return '#';
        }

        return (
            page.dataset.pageUrl.replace(
                /\/+$/,
                ''
            ) +
            '/' +
            encodeURIComponent(id)
        );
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

        var currentPage =
            this.state.page;

        var html =
            '<nav aria-label="Resource pages">' +
            '<ul class="pagination ' +
            'justify-content-end">';

        html +=
            '<li class="page-item ' +
            (
                currentPage <= 1
                    ? 'disabled'
                    : ''
            ) +
            '">' +
            '<button type="button" ' +
            'class="page-link" ' +
            'data-page="' +
            (currentPage - 1) +
            '" ' +
            (
                currentPage <= 1
                    ? 'disabled'
                    : ''
            ) +
            '>' +
            'Previous' +
            '</button>' +
            '</li>';

        for (
            var page = 1;
            page <= totalPages;
            page++
        ) {
            html +=
                '<li class="page-item ' +
                (
                    page === currentPage
                        ? 'active'
                        : ''
                ) +
                '">' +
                '<button type="button" ' +
                'class="page-link" ' +
                'data-page="' +
                page +
                '">' +
                page +
                '</button>' +
                '</li>';
        }

        html +=
            '<li class="page-item ' +
            (
                currentPage >= totalPages
                    ? 'disabled'
                    : ''
            ) +
            '">' +
            '<button type="button" ' +
            'class="page-link" ' +
            'data-page="' +
            (currentPage + 1) +
            '" ' +
            (
                currentPage >= totalPages
                    ? 'disabled'
                    : ''
            ) +
            '>' +
            'Next' +
            '</button>' +
            '</li>';

        html +=
            '</ul>' +
            '</nav>';

        container.innerHTML = html;

        var buttons =
            container.querySelectorAll(
                '[data-page]'
            );

        buttons.forEach(
            function (button) {
                button.addEventListener(
                    'click',
                    function () {
                        var page =
                            Number(
                                button.dataset.page
                            );

                        if (
                            !Number.isInteger(
                                page
                            ) ||
                            page < 1 ||
                            page > totalPages ||
                            page === currentPage
                        ) {
                            return;
                        }

                        this.state.page =
                            page;

                        this.load();
                    }.bind(this)
                );
            }.bind(this)
        );
    },

    showLoading: function () {
        var body =
            document.getElementById(
                'resource-table-body'
            );

        if (!body) {
            return;
        }

        body.innerHTML =
            '<tr data-resource-state="loading">' +
            '<td colspan="9" ' +
            'class="text-center py-5 text-muted">' +
            'Loading resources...' +
            '</td>' +
            '</tr>';
    },

    showAlert: function (
        message,
        type
    ) {
        var alert =
            document.getElementById(
                'resource-list-alert'
            );

        if (!alert) {
            return;
        }

        alert.className =
            'alert alert-' +
            type +
            ' mb-3';

        alert.textContent =
            message;
    },

    clearAlert: function () {
        var alert =
            document.getElementById(
                'resource-list-alert'
            );

        if (!alert) {
            return;
        }

        alert.className = 'mb-3';
        alert.textContent = '';
    },

    getValue: function (id) {
        var element =
            document.getElementById(id);

        if (!element) {
            return '';
        }

        return String(
            element.value || ''
        ).trim();
    },

    getValueFromObject: function (
        object,
        key
    ) {
        if (
            !object ||
            typeof object !== 'object'
        ) {
            return null;
        }

        return Object.prototype.hasOwnProperty.call(
            object,
            key
        )
            ? object[key]
            : null;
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
                value.toLowerCase() === 'true'
            );
        }

        return false;
    },

    isValidId: function (id) {
        if (typeof id === 'number') {
            return (
                Number.isInteger(id) &&
                id > 0
            );
        }

        if (
            typeof id === 'string' &&
            /^\d+$/.test(id)
        ) {
            return Number(id) > 0;
        }

        return false;
    },

    escapeHtml: function (value) {
        if (
            value === null ||
            value === undefined
        ) {
            return '';
        }

        return String(value)
            .replace(
                /&/g,
                '&amp;'
            )
            .replace(
                /</g,
                '&lt;'
            )
            .replace(
                />/g,
                '&gt;'
            )
            .replace(
                /"/g,
                '&quot;'
            )
            .replace(
                /'/g,
                '&#039;'
            );
    }
};

(function () {
    var init =
        function () {
            window.App.Pages.Resources
                .ResourcesPage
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