'use strict';

/**
 * Campus Service Booking System
 *
 * Time slot administration page.
 *
 * Responsibilities:
 * - Load time slots.
 * - Render the time slot table.
 * - Manage filters.
 * - Manage pagination.
 * - Open the create/edit modal.
 * - Perform update, delete, activate, and deactivate actions.
 * - Delegate HTTP requests to the TimeSlots API client.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking time slot page requires jQuery.'
        );
    }

    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.TimeSlots =
        window.App.Pages.TimeSlots || {};

    const Page = {};

    const state = {
        page: 1,
        limit: 10,
        total: 0,
        loading: false,
        editingId: null
    };

    let modal = null;

    /**
     * Escape HTML before inserting dynamic values.
     *
     * @param {*} value Value to escape.
     * @returns {string} Escaped HTML.
     */
    function escapeHtml(value) {
        return $('<div>')
            .text(
                value === null ||
                value === undefined
                    ? ''
                    : String(value)
            )
            .html();
    }

    /**
     * Get the time slot page element.
     *
     * @returns {HTMLElement} Page element.
     */
    function getPageElement() {
        const element =
            document.getElementById(
                'timeSlotsPage'
            );

        if (!element) {
            throw new Error(
                'Time slot page element was not found.'
            );
        }

        return element;
    }

    /**
     * Get the configured page URL.
     *
     * @returns {string} Page URL.
     */
    function getPageUrl() {
        const url =
            getPageElement().dataset.pageUrl ||
            '';

        return url.replace(/\/+$/, '');
    }

    /**
     * Set an alert message.
     *
     * @param {string} message Alert message.
     * @param {string} type Bootstrap alert type.
     * @param {string} targetId Alert element ID.
     * @returns {void}
     */
    function showAlert(
        message,
        type = 'danger',
        targetId = 'time-slot-list-alert'
    ) {
        const $alert =
            $(`#${targetId}`);

        if (!$alert.length) {
            return;
        }

        if (!message) {
            $alert.empty().hide();
            return;
        }

        $alert
            .removeClass()
            .addClass(
                `alert alert-${escapeHtml(type)}`
            )
            .text(message)
            .show();
    }

    /**
     * Clear an alert.
     *
     * @param {string} targetId Alert element ID.
     * @returns {void}
     */
    function clearAlert(
        targetId = 'time-slot-list-alert'
    ) {
        showAlert('', 'info', targetId);
    }

    /**
     * Set the table loading state.
     *
     * @param {boolean} loading Whether the table is loading.
     * @returns {void}
     */
    function setLoading(loading) {
        state.loading = loading;

        const $body =
            $('#time-slot-table-body');

        if (loading) {
            $body.html(`
                <tr>
                    <td
                        colspan="6"
                        class="text-center text-muted py-4"
                    >
                        Loading...
                    </td>
                </tr>
            `);
        }
    }

    /**
     * Read filter values.
     *
     * @returns {Object} Filter query parameters.
     */
    function getFilters() {
        const filters = {};

        const date =
            $('#time-slot-date-filter').val();

        const dateFrom =
            $('#time-slot-date-from-filter').val();

        const dateTo =
            $('#time-slot-date-to-filter').val();

        const peak =
            $('#time-slot-peak-filter').val();

        const active =
            $('#time-slot-active-filter').val();

        if (date) {
            filters.slot_date = date;
        }

        if (dateFrom) {
            filters.date_from = dateFrom;
        }

        if (dateTo) {
            filters.date_to = dateTo;
        }

        if (peak !== '') {
            filters.is_peak = peak;
        }

        if (active !== '') {
            filters.is_active = active;
        }

        return filters;
    }

    /**
     * Render a boolean status.
     *
     * @param {boolean} value Boolean value.
     * @param {string} trueLabel Label for true.
     * @param {string} falseLabel Label for false.
     * @returns {string} Badge HTML.
     */
    function renderBooleanBadge(
        value,
        trueLabel,
        falseLabel
    ) {
        const label =
            value
                ? trueLabel
                : falseLabel;

        const type =
            value
                ? 'success'
                : 'secondary';

        return `
            <span class="badge text-bg-${type}">
                ${escapeHtml(label)}
            </span>
        `;
    }

    /**
     * Render a time slot row.
     *
     * @param {Object} timeSlot Time slot data.
     * @returns {string} Table row HTML.
     */
    function renderRow(timeSlot) {
        const id =
            Number(timeSlot.id);

        return `
            <tr data-time-slot-id="${id}">
                <td>
                    ${escapeHtml(timeSlot.slot_date)}
                </td>

                <td>
                    ${escapeHtml(timeSlot.start_time)}
                </td>

                <td>
                    ${escapeHtml(timeSlot.end_time)}
                </td>

                <td>
                    ${renderBooleanBadge(
                        Boolean(timeSlot.is_peak),
                        'Peak',
                        'Off-peak'
                    )}
                </td>

                <td>
                    ${renderBooleanBadge(
                        Boolean(timeSlot.is_active),
                        'Active',
                        'Inactive'
                    )}
                </td>

                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <button
                            type="button"
                            class="btn btn-outline-primary"
                            data-time-slot-action="edit"
                            data-time-slot-id="${id}"
                        >
                            Edit
                        </button>

                        ${
                            timeSlot.is_active
                                ? `
                                    <button
                                        type="button"
                                        class="btn btn-outline-warning resource-action-button"
                                        data-time-slot-action="deactivate"
                                        data-time-slot-id="${id}"
                                    >
                                        Deactivate
                                    </button>
                                `
                                : `
                                    <button
                                        type="button"
                                        class="btn btn-outline-success resource-action-button"
                                        data-time-slot-action="activate"
                                        data-time-slot-id="${id}"
                                    >
                                        Activate
                                    </button>
                                `
                        }

                        <button
                            type="button"
                            class="btn btn-outline-danger"
                            data-time-slot-action="delete"
                            data-time-slot-id="${id}"
                        >
                            Delete
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    /**
     * Extract list data from a normalized response.
     *
     * @param {Object} response Normalized response.
     * @returns {Object} List data.
     */
    function getListData(response) {
        const data =
            window.App.Core.Response.getData(
                response
            );

        if (Array.isArray(data)) {
            return {
                items: data,
                total: data.length,
                page: state.page,
                limit: state.limit
            };
        }

        if (
            data &&
            typeof data === 'object'
        ) {
            const items =
                Array.isArray(data.items)
                    ? data.items
                    : Array.isArray(data.data)
                        ? data.data
                        : [];

            return {
                items,
                total:
                    Number(
                        data.total ??
                        data.meta?.total ??
                        items.length
                    ),
                page:
                    Number(
                        data.page ??
                        data.meta?.page ??
                        state.page
                    ),
                limit:
                    Number(
                        data.limit ??
                        data.meta?.limit ??
                        state.limit
                    )
            };
        }

        return {
            items: [],
            total: 0,
            page: state.page,
            limit: state.limit
        };
    }

    /**
     * Render the time slot table.
     *
     * @param {Array<Object>} timeSlots Time slots.
     * @returns {void}
     */
    function renderTable(timeSlots) {
        const $body =
            $('#time-slot-table-body');

        if (!timeSlots.length) {
            $body.html(`
                <tr>
                    <td
                        colspan="6"
                        class="text-center text-muted py-4"
                    >
                        No time slots found.
                    </td>
                </tr>
            `);

            return;
        }

        $body.html(
            timeSlots
                .map(renderRow)
                .join('')
        );
    }

    /**
     * Render pagination controls.
     *
     * @param {number} total Total number of records.
     * @param {number} page Current page.
     * @param {number} limit Records per page.
     * @returns {void}
     */
    function renderPagination(
        total,
        page,
        limit
    ) {
        const $pagination =
            $('#time-slot-pagination');

        if (!$pagination.length) {
            return;
        }

        const totalPages =
            Math.ceil(
                total / limit
            );

        if (totalPages <= 1) {
            $pagination.empty();
            return;
        }

        const items = [];

        items.push(`
            <li class="page-item ${
                page <= 1
                    ? 'disabled'
                    : ''
            }">
                <button
                    type="button"
                    class="page-link"
                    data-time-slot-page="${
                        Math.max(1, page - 1)
                    }"
                    ${
                        page <= 1
                            ? 'disabled'
                            : ''
                    }
                >
                    Previous
                </button>
            </li>
        `);

        for (
            let number = 1;
            number <= totalPages;
            number += 1
        ) {
            items.push(`
                <li class="page-item ${
                    number === page
                        ? 'active'
                        : ''
                }">
                    <button
                        type="button"
                        class="page-link"
                        data-time-slot-page="${number}"
                    >
                        ${number}
                    </button>
                </li>
            `);
        }

        items.push(`
            <li class="page-item ${
                page >= totalPages
                    ? 'disabled'
                    : ''
            }">
                <button
                    type="button"
                    class="page-link"
                    data-time-slot-page="${
                        Math.min(
                            totalPages,
                            page + 1
                        )
                    }"
                    ${
                        page >= totalPages
                            ? 'disabled'
                            : ''
                    }
                >
                    Next
                </button>
            </li>
        `);

        $pagination.html(
            items.join('')
        );
    }

    /**
     * Load the time slot list.
     *
     * @param {number} page Page number.
     * @returns {void}
     */
    function load(page = 1) {
        if (state.loading) {
            return;
        }

        state.page = Math.max(
            1,
            Number(page) || 1
        );

        clearAlert();
        setLoading(true);

        const params = {
            ...getFilters(),
            limit: state.limit,
            offset:
                (state.page - 1) *
                state.limit
        };

        window.App.Pages.TimeSlots.Api
            .list(params)
            .done(function (
                payload,
                textStatus,
                xhr
            ) {
                const response =
                    window.App.Core.Response.normalize(
                        payload,
                        xhr?.status || 200
                    );

                if (!response.success) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );

                    renderTable([]);
                    return;
                }

                const result =
                    getListData(response);

                state.total =
                    result.total;

                state.page =
                    result.page;

                state.limit =
                    result.limit ||
                    state.limit;

                renderTable(
                    result.items
                );

                renderPagination(
                    result.total,
                    result.page,
                    result.limit ||
                        state.limit
                );
            })
            .fail(function (
                xhr,
                textStatus,
                errorThrown
            ) {
                const response =
                    xhr?.responseJSON
                        ? window.App.Core.Response.normalize(
                            xhr.responseJSON,
                            xhr.status || 0
                        )
                        : window.App.Core.Response
                            .normalizeNetworkError(
                                xhr,
                                textStatus,
                                errorThrown
                            );

                showAlert(
                    window.App.Core.Response
                        .getErrorMessage(
                            response
                        )
                );

                renderTable([]);
                renderPagination(0, 1, state.limit);
            })
            .always(function () {
                state.loading = false;
            });
    }

    /**
     * Reset the time slot form.
     *
     * @returns {void}
     */
    function resetForm() {
        const form =
            document.getElementById(
                'time-slot-form'
            );

        if (form) {
            form.reset();
        }

        $('#time-slot-id').val('');
        $('#time-slot-is-active').prop(
            'checked',
            true
        );

        $('#timeSlotModalLabel').text(
            'Add Time Slot'
        );

        clearAlert(
            'time-slot-form-alert'
        );

        $('.is-invalid', form)
            .removeClass('is-invalid');

        $('.invalid-feedback', form)
            .remove();
    }

    /**
     * Open the time slot modal.
     *
     * @param {string} mode Modal mode.
     * @returns {void}
     */
    function openModal(mode = 'create') {
        resetForm();

        if (mode === 'create') {
            modal.show();
        }
    }

    /**
     * Populate the form from a time slot.
     *
     * @param {Object} timeSlot Time slot data.
     * @returns {void}
     */
    function populateForm(timeSlot) {
        state.editingId =
            Number(timeSlot.id);

        $('#time-slot-id').val(
            timeSlot.id
        );

        $('#time-slot-slot-date').val(
            timeSlot.slot_date
        );

        $('#time-slot-start-time').val(
            String(
                timeSlot.start_time || ''
            ).slice(0, 5)
        );

        $('#time-slot-end-time').val(
            String(
                timeSlot.end_time || ''
            ).slice(0, 5)
        );

        $('#time-slot-is-peak').prop(
            'checked',
            Boolean(timeSlot.is_peak)
        );

        $('#time-slot-is-active').prop(
            'checked',
            Boolean(timeSlot.is_active)
        );

        $('#timeSlotModalLabel').text(
            'Edit Time Slot'
        );
    }

    /**
     * Open the edit modal.
     *
     * @param {number|string} id Time slot ID.
     * @returns {void}
     */
    function edit(id) {
        clearAlert();

        window.App.Pages.TimeSlots.Api
            .find(id)
            .done(function (
                payload,
                textStatus,
                xhr
            ) {
                const response =
                    window.App.Core.Response.normalize(
                        payload,
                        xhr?.status || 200
                    );

                if (!response.success) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );

                    return;
                }

                const data =
                    window.App.Core.Response
                        .getData(response);

                if (
                    !data ||
                    typeof data !== 'object'
                ) {
                    showAlert(
                        'Invalid time slot data received.'
                    );

                    return;
                }

                resetForm();
                populateForm(data);
                modal.show();
            })
            .fail(function (
                xhr,
                textStatus,
                errorThrown
            ) {
                const response =
                    xhr?.responseJSON
                        ? window.App.Core.Response.normalize(
                            xhr.responseJSON,
                            xhr.status || 0
                        )
                        : window.App.Core.Response
                            .normalizeNetworkError(
                                xhr,
                                textStatus,
                                errorThrown
                            );

                showAlert(
                    window.App.Core.Response
                        .getErrorMessage(
                            response
                        )
                );
            });
    }

    /**
     * Read form data.
     *
     * @returns {Object} Time slot payload.
     */
    function getFormData() {
        return {
            slot_date:
                String(
                    $('#time-slot-slot-date').val() ||
                    ''
                ),
            start_time:
                String(
                    $('#time-slot-start-time').val() ||
                    ''
                ),
            end_time:
                String(
                    $('#time-slot-end-time').val() ||
                    ''
                ),
            is_peak:
                $('#time-slot-is-peak').is(
                    ':checked'
                ),
            is_active:
                $('#time-slot-is-active').is(
                    ':checked'
                )
        };
    }

    /**
     * Render validation errors.
     *
     * @param {Object} response Normalized error response.
     * @returns {void}
     */
    function renderValidationErrors(response) {
        const errors =
            window.App.Core.Response
                .getValidationErrors(
                    response
                );

        Object.entries(errors)
            .forEach(function (
                [field, messages]
            ) {
                const selector =
                    `#time-slot-${field}`;

                const $field =
                    $(selector);

                if (!$field.length) {
                    return;
                }

                $field.addClass(
                    'is-invalid'
                );

                const message =
                    Array.isArray(messages)
                        ? messages.join(' ')
                        : String(messages);

                $field.after(`
                    <div class="invalid-feedback">
                        ${escapeHtml(message)}
                    </div>
                `);
            });
    }

    /**
     * Save the time slot.
     *
     * @returns {void}
     */
    function save() {
        const $button =
            $('#time-slot-save-button');

        const data =
            getFormData();

        clearAlert(
            'time-slot-form-alert'
        );

        $('.is-invalid')
            .removeClass('is-invalid');

        $('.invalid-feedback')
            .remove();

        $button
            .prop('disabled', true)
            .text('Saving...');

        const request =
            state.editingId
                ? window.App.Pages.TimeSlots.Api
                    .update(
                        state.editingId,
                        data
                    )
                : window.App.Pages.TimeSlots.Api
                    .create(data);

        window.App.Core.Response.handle(
            request,
            {
                success: function () {
                    modal.hide();
                    load(state.page);
                },

                validation: function (response) {
                    renderValidationErrors(
                        response
                    );

                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                authentication: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                authorization: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                conflict: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                server: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                network: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                error: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            ),
                        'danger',
                        'time-slot-form-alert'
                    );
                },

                complete: function () {
                    $button
                        .prop(
                            'disabled',
                            false
                        )
                        .text('Save');
                }
            }
        );
    }

    /**
     * Delete a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @returns {void}
     */
    function remove(id) {
        if (
            !window.confirm(
                'Are you sure you want to delete this time slot?'
            )
        ) {
            return;
        }

        window.App.Core.Response.handle(
            window.App.Pages.TimeSlots.Api
                .remove(id),
            {
                success: function () {
                    load(state.page);
                },

                error: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                conflict: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                authentication: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                authorization: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                server: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                network: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                }
            }
        );
    }

    /**
     * Change the active state of a time slot.
     *
     * @param {number|string} id Time slot ID.
     * @param {boolean} active Desired active state.
     * @returns {void}
     */
    function changeActiveState(
        id,
        active
    ) {
        const request =
            active
                ? window.App.Pages.TimeSlots.Api
                    .activate(id)
                : window.App.Pages.TimeSlots.Api
                    .deactivate(id);

        window.App.Core.Response.handle(
            request,
            {
                success: function () {
                    load(state.page);
                },

                error: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                conflict: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                authentication: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                authorization: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                server: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                },

                network: function (response) {
                    showAlert(
                        window.App.Core.Response
                            .getErrorMessage(
                                response
                            )
                    );
                }
            }
        );
    }

    /**
     * Bind page events.
     *
     * @returns {void}
     */
    function bindEvents() {
        $('#time-slot-add-button')
            .on('click', function () {
                state.editingId = null;
                resetForm();
                modal.show();
            });

        $('#time-slot-filter-button')
            .on('click', function () {
                load(1);
            });

        $('#time-slot-reset-button')
            .on('click', function () {
                $('#time-slot-date-filter').val('');
                $('#time-slot-date-from-filter').val('');
                $('#time-slot-date-to-filter').val('');
                $('#time-slot-peak-filter').val('');
                $('#time-slot-active-filter').val('');

                load(1);
            });

        $('#time-slot-form')
            .on('submit', function (event) {
                event.preventDefault();
                save();
            });

        $(document)
            .on(
                'click',
                '[data-time-slot-action="edit"]',
                function () {
                    edit(
                        $(this).data(
                            'time-slot-id'
                        )
                    );
                }
            )
            .on(
                'click',
                '[data-time-slot-action="delete"]',
                function () {
                    remove(
                        $(this).data(
                            'time-slot-id'
                        )
                    );
                }
            )
            .on(
                'click',
                '[data-time-slot-action="activate"]',
                function () {
                    changeActiveState(
                        $(this).data(
                            'time-slot-id'
                        ),
                        true
                    );
                }
            )
            .on(
                'click',
                '[data-time-slot-action="deactivate"]',
                function () {
                    changeActiveState(
                        $(this).data(
                            'time-slot-id'
                        ),
                        false
                    );
                }
            )
            .on(
                'click',
                '[data-time-slot-page]',
                function () {
                    const page =
                        Number(
                            $(this).data(
                                'time-slot-page'
                            )
                        );

                    if (
                        Number.isInteger(page) &&
                        page > 0
                    ) {
                        load(page);
                    }
                }
            );
    }

    /**
     * Initialize the time slot page.
     *
     * @returns {void}
     */
    function init() {
        if (
            !document.getElementById(
                'timeSlotsPage'
            )
        ) {
            return;
        }

        const modalElement =
            document.getElementById(
                'timeSlotModal'
            );

        if (
            modalElement &&
            window.bootstrap
        ) {
            modal =
                new window.bootstrap.Modal(
                    modalElement
                );
        } else {
            throw new Error(
                'Bootstrap modal is required for the time slot page.'
            );
        }

        state.editingId = null;

        bindEvents();
        load(1);
    }

    Page.init = init;
    Page.load = load;

    window.App.Pages.TimeSlots.Page =
        Page;

    $(init);

})(window, window.jQuery);