'use strict';

window.App = window.App || {};
window.App.Pages = window.App.Pages || {};
window.App.Pages.Resources = window.App.Pages.Resources || {};

window.App.Pages.Resources.LocationsUI = {
    state: {
        page: 1,
        perPage: 10,
        sort: 'name',
        direction: 'asc'
    },

    /**
     * Initialize the location management page.
     *
     * @return {void}
     */
    init: function () {
        if (!document.getElementById('locationsPage')) {
            return;
        }

        this.bindEvents();
        this.load();
    },

    /**
     * Bind page events.
     *
     * @return {void}
     */
    bindEvents: function () {
        var self = this;

        $('#locationCreateButton').on(
            'click',
            function () {
                self.resetForm();
            }
        );

        $('#locationForm').on(
            'submit',
            function (event) {
                event.preventDefault();
                self.submitForm();
            }
        );

        $('#locationResetFilters').on(
            'click',
            function () {
                self.resetFilters();
            }
        );

        $('#locationSearch').on(
            'input',
            function () {
                self.state.page = 1;
                self.load();
            }
        );

        $('#locationBuildingFilter').on(
            'input',
            function () {
                self.state.page = 1;
                self.load();
            }
        );

        $('#locationFloorFilter').on(
            'input',
            function () {
                self.state.page = 1;
                self.load();
            }
        );

        $('#locationStatus').on(
            'change',
            function () {
                self.state.page = 1;
                self.load();
            }
        );

        $('#locationTableBody').on(
            'click',
            '[data-location-action]',
            function () {
                var button = $(this);
                var action = button.data('location-action');
                var id = button.data('location-id');

                if (action === 'edit') {
                    self.edit(id);
                }

                if (action === 'toggle') {
                    self.toggle(
                        id,
                        button.data('active')
                    );
                }
            }
        );
    },

    /**
     * Load locations.
     *
     * @return {void}
     */
    load: function () {
        var self = this;

        this.setLoading(true);

        window.App.Pages.Resources.Locations.handle(
            window.App.Pages.Resources.Locations.list(
                this.buildParams()
            ),
            {
                success: function (response) {
                    self.render(response);
                },

                validation: function (response) {
                    self.showError(response);
                },

                authentication: function (response) {
                    self.showError(response);
                },

                authorization: function (response) {
                    self.showError(response);
                },

                server: function (response) {
                    self.showError(response);
                },

                network: function (response) {
                    self.showError(response);
                },

                error: function (response) {
                    self.showError(response);
                },

                complete: function () {
                    self.setLoading(false);
                }
            }
        );
    },

    /**
     * Build list query parameters.
     *
     * @return {Object} Query parameters.
     */
    buildParams: function () {
        var status =
            $('#locationStatus').val();

        var params = {
            page: this.state.page,
            limit: this.state.perPage,
            sort: this.state.sort,
            direction: this.state.direction,
            search:
                $('#locationSearch').val().trim(),
            building:
                $('#locationBuildingFilter')
                    .val()
                    .trim(),
            floor:
                $('#locationFloorFilter')
                    .val()
                    .trim()
        };

        if (status === 'true') {
            params.is_active = true;
        }

        if (status === 'false') {
            params.is_active = false;
        }

        return params;
    },

    /**
     * Render the location list.
     *
     * @param {Object} response Normalized API response.
     * @return {void}
     */
    render: function (response) {
        var data =
            window.App.Core.Response.getData(response);

        var items = Array.isArray(data)
            ? data
            : [];

        var meta = response?.meta || null;

        this.renderTable(items);

        if (items.length === 0) {
            $('#locationEmpty').removeClass('d-none');
            $('#locationTableContainer').addClass('d-none');
        } else {
            $('#locationEmpty').addClass('d-none');
            $('#locationTableContainer').removeClass('d-none');
        }

        this.renderPagination(meta);
    },

    /**
     * Render location table rows.
     *
     * @param {Array} items Location records.
     * @return {void}
     */
    renderTable: function (items) {
        var tbody = $('#locationTableBody');

        tbody.empty();

        items.forEach(function (location) {
            var id = location.id;
            var active = location.is_active === true;
            var statusLabel = active
                ? 'Active'
                : 'Inactive';

            var statusClass = active
                ? 'text-bg-success'
                : 'text-bg-secondary';

            var toggleLabel = active
                ? 'Deactivate'
                : 'Activate';

            var row = $('<tr>');

            row.append(
                $('<td>').text(
                    location.name || ''
                )
            );

            row.append(
                $('<td>').text(
                    location.building || '—'
                )
            );

            row.append(
                $('<td>').text(
                    location.floor || '—'
                )
            );

            row.append(
                $('<td>').text(
                    location.room_number || '—'
                )
            );

            row.append(
                $('<td>').append(
                    $('<span>')
                        .addClass(
                            'badge ' +
                            statusClass +
                            ' location-badge'
                        )
                        .text(statusLabel)
                )
            );

            var actions = $('<div>')
                .addClass('location-actions');

            actions.append(
                $('<button>')
                    .attr('type', 'button')
                    .addClass(
                        'btn btn-sm btn-outline-primary'
                    )
                    .attr(
                        'data-location-action',
                        'edit'
                    )
                    .attr(
                        'data-location-id',
                        id
                    )
                    .text('Edit')
            );

            actions.append(
                $('<button>')
                    .attr('type', 'button')
                    .addClass(
                        'btn btn-sm btn-outline-secondary'
                    )
                    .attr(
                        'data-location-action',
                        'toggle'
                    )
                    .attr(
                        'data-location-id',
                        id
                    )
                    .attr(
                        'data-active',
                        active
                    )
                    .text(toggleLabel)
            );

            row.append(
                $('<td>')
                    .addClass('text-end')
                    .append(actions)
            );

            tbody.append(row);
        });
    },

    /**
     * Render pagination.
     *
     * @param {Object|null} meta API pagination metadata.
     * @return {void}
     */
    renderPagination: function (meta) {
        var container =
            $('#locationPagination');

        container.empty();

        if (!meta) {
            return;
        }

        var currentPage =
            Number(meta.page || this.state.page);

        var totalPages =
            Number(meta.total_pages || 1);

        if (totalPages <= 1) {
            return;
        }

        var self = this;

        var pagination = $('<ul>')
            .addClass(
                'pagination justify-content-end mb-0'
            );

        for (
            var page = 1;
            page <= totalPages;
            page++
        ) {
            var item = $('<li>')
                .addClass(
                    'page-item' +
                    (
                        page === currentPage
                            ? ' active'
                            : ''
                    )
                );

            var link = $('<button>')
                .attr('type', 'button')
                .addClass('page-link')
                .text(page);

            link.on(
                'click',
                function () {
                    self.state.page =
                        Number($(this).text());

                    self.load();
                }
            );

            item.append(link);
            pagination.append(item);
        }

        container.append(pagination);
    },

    /**
     * Edit a location.
     *
     * @param {number|string} id Location ID.
     * @return {void}
     */
    edit: function (id) {
        var self = this;

        window.App.Pages.Resources.Locations.handle(
            window.App.Pages.Resources.Locations.find(id),
            {
                success: function (response) {
                    var location =
                        window.App.Core.Response.getData(
                            response
                        );

                    self.fillForm(location);
                    self.openModal();
                },

                error: function (response) {
                    self.showError(response);
                },

                validation: function (response) {
                    self.showError(response);
                },

                authentication: function (response) {
                    self.showError(response);
                },

                authorization: function (response) {
                    self.showError(response);
                },

                notFound: function (response) {
                    self.showError(response);
                },

                conflict: function (response) {
                    self.showError(response);
                },

                server: function (response) {
                    self.showError(response);
                },

                network: function (response) {
                    self.showError(response);
                }
            }
        );
    },

    /**
     * Submit the location form.
     *
     * @return {void}
     */
    submitForm: function () {
        var self = this;
        var id = $('#locationId').val();

        var data = {
            name:
                $('#locationName').val().trim(),
            building:
                $('#locationBuilding')
                    .val()
                    .trim() || null,
            floor:
                $('#locationFloor')
                    .val()
                    .trim() || null,
            room_number:
                $('#locationRoomNumber')
                    .val()
                    .trim() || null,
            description:
                $('#locationDescription')
                    .val()
                    .trim() || null,
            is_active:
                $('#locationIsActive').is(':checked')
        };

        this.clearValidation();

        var request = id
            ? window.App.Pages.Resources.Locations.update(
                id,
                data
            )
            : window.App.Pages.Resources.Locations.create(
                data
            );

        window.App.Pages.Resources.Locations.handle(
            request,
            {
                success: function () {
                    self.closeModal();
                    self.showSuccess(
                        id
                            ? 'Location updated successfully.'
                            : 'Location created successfully.'
                    );
                    self.load();
                },

                validation: function (response) {
                    self.showValidation(response);
                },

                conflict: function (response) {
                    self.showError(response);
                },

                authorization: function (response) {
                    self.showError(response);
                },

                authentication: function (response) {
                    self.showError(response);
                },

                server: function (response) {
                    self.showError(response);
                },

                network: function (response) {
                    self.showError(response);
                },

                error: function (response) {
                    self.showError(response);
                }
            }
        );
    },

    /**
     * Toggle a location active state.
     *
     * @param {number|string} id Location ID.
     * @param {boolean|string} active Current active state.
     * @return {void}
     */
    toggle: function (id, active) {
        var self = this;
        var isActive =
            active === true ||
            active === 'true';

        var request = isActive
            ? window.App.Pages.Resources.Locations.deactivate(id)
            : window.App.Pages.Resources.Locations.activate(id);

        window.App.Pages.Resources.Locations.handle(
            request,
            {
                success: function () {
                    self.showSuccess(
                        isActive
                            ? 'Location deactivated successfully.'
                            : 'Location activated successfully.'
                    );
                    self.load();
                },

                error: function (response) {
                    self.showError(response);
                },

                conflict: function (response) {
                    self.showError(response);
                },

                authorization: function (response) {
                    self.showError(response);
                },

                authentication: function (response) {
                    self.showError(response);
                },

                server: function (response) {
                    self.showError(response);
                },

                network: function (response) {
                    self.showError(response);
                }
            }
        );
    },

    /**
     * Fill the location form.
     *
     * @param {Object} location Location data.
     * @return {void}
     */
    fillForm: function (location) {
        $('#locationId').val(location.id || '');
        $('#locationName').val(location.name || '');
        $('#locationBuilding').val(
            location.building || ''
        );
        $('#locationFloor').val(
            location.floor || ''
        );
        $('#locationRoomNumber').val(
            location.room_number || ''
        );
        $('#locationDescription').val(
            location.description || ''
        );
        $('#locationIsActive').prop(
            'checked',
            location.is_active !== false
        );

        $('#locationModalLabel').text(
            'Edit Location'
        );

        this.clearValidation();
    },

    /**
     * Reset the location form.
     *
     * @return {void}
     */
    resetForm: function () {
        $('#locationForm')[0].reset();
        $('#locationId').val('');
        $('#locationIsActive').prop(
            'checked',
            true
        );
        $('#locationModalLabel').text(
            'Add Location'
        );

        this.clearValidation();
    },

    /**
     * Open the location modal.
     *
     * @return {void}
     */
    openModal: function () {
        var element =
            document.getElementById(
                'locationModal'
            );

        var modal =
            bootstrap.Modal.getOrCreateInstance(
                element
            );

        modal.show();
    },

    /**
     * Close the location modal.
     *
     * @return {void}
     */
    closeModal: function () {
        var element =
            document.getElementById(
                'locationModal'
            );

        var modal =
            bootstrap.Modal.getOrCreateInstance(
                element
            );

        modal.hide();
    },

    /**
     * Clear form validation state.
     *
     * @return {void}
     */
    clearValidation: function () {
        var form = $('#locationForm');

        form.find('.is-invalid')
            .removeClass('is-invalid');

        form.find('[data-field-error]')
            .text('');
    },

    /**
     * Show validation errors.
     *
     * @param {Object} response Normalized response.
     * @return {void}
     */
    showValidation: function (response) {
        this.clearValidation();

        var errors =
            window.App.Core.Response
                .getValidationErrors(response);

        Object.keys(errors).forEach(
            function (field) {
                var input =
                    $(
                        '#locationForm [name="' +
                        field +
                        '"]'
                    );

                input.addClass('is-invalid');

                var message =
                    Array.isArray(errors[field])
                        ? errors[field][0]
                        : errors[field];

                $(
                    '#locationForm [data-field-error="' +
                    field +
                    '"]'
                ).text(message);
            }
        );
    },

    /**
     * Show a page error.
     *
     * @param {Object} response Normalized response.
     * @return {void}
     */
    showError: function (response) {
        var message =
            window.App.Core.Response.getErrorMessage(
                response
            );

        this.showAlert(
            'danger',
            message
        );
    },

    /**
     * Show a success message.
     *
     * @param {string} message Success message.
     * @return {void}
     */
    showSuccess: function (message) {
        this.showAlert(
            'success',
            message
        );
    },

    /**
     * Show an alert.
     *
     * @param {string} type Alert type.
     * @param {string} message Alert message.
     * @return {void}
     */
    showAlert: function (type, message) {
        $('#locationAlert').html(
            '<div class="alert alert-' +
            type +
            ' alert-dismissible fade show" role="alert">' +
            $('<div>').text(message).html() +
            '<button type="button" class="btn-close" ' +
            'data-bs-dismiss="alert" aria-label="Close"></button>' +
            '</div>'
        );
    },

    /**
     * Set loading state.
     *
     * @param {boolean} loading Whether loading is active.
     * @return {void}
     */
    setLoading: function (loading) {
        $('#locationLoading')
            .toggleClass('d-none', !loading);

        $('#locationTableContainer')
            .toggleClass('d-none', loading);
    },

    /**
     * Reset location filters.
     *
     * @return {void}
     */
    resetFilters: function () {
        $('#locationSearch').val('');
        $('#locationBuildingFilter').val('');
        $('#locationFloorFilter').val('');
        $('#locationStatus').val('');

        this.state.page = 1;
        this.load();
    }
};

(function () {
    var init = function () {
        window.App.Pages.Resources.LocationsUI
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