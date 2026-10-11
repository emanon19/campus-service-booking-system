(function ($) {
    'use strict';

    const SELECTORS = {
        page: '[data-reports-page]',
        form: '[data-reports-filter-form]',
        type: '[data-reports-type]',
        startDate: '[data-reports-start-date]',
        endDate: '[data-reports-end-date]',
        status: '[data-reports-status]',
        apply: '[data-reports-apply]',
        reset: '[data-reports-reset]',
        refresh: '[data-reports-refresh]',
        loading: '[data-reports-loading]',
        empty: '[data-reports-empty]',
        error: '[data-reports-error]',
        tableHead: '[data-reports-table-head]',
        tableBody: '[data-reports-table-body]',
        previous: '[data-reports-page-prev]',
        next: '[data-reports-page-next]',
        paginationInfo: '[data-reports-pagination-info]',
        resultCount: '[data-reports-result-count]',
        summaryCaption: '[data-reports-summary-caption]',
        metric: '[data-reports-metric]'
    };

    const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'approvals',
        'peak_hours'
    ];

    const METRIC_FIELDS = {
        total: [
            'total',
            'total_bookings',
            'total_resources',
            'total_approvals',
            'total_records',
            'total_peak_slots',
            'occupied_peak_slots',
            'active_peak_bookings'
        ],
        approved: [
            'approved',
            'approved_bookings',
            'approved_approvals'
        ],
        pending: [
            'pending',
            'pending_bookings',
            'pending_approvals'
        ],
        rejected: [
            'rejected',
            'rejected_bookings',
            'rejected_approvals'
        ]
    };

    /**
     * Initialize the reports page.
     *
     * @param {jQuery} $page Reports page root.
     */
    function initialize($page) {
        const configuredUrl = String($page.attr('data-api-url') || '')
            .replace(/\/+$/, '');

        const apiUrl = configuredUrl.endsWith('/api/reports')
            ? configuredUrl
            : configuredUrl + '/api/reports';

        const state = {
            page: 1,
            limit: 20,
            request: null,
            requestId: 0
        };

        if (!configuredUrl) {
            showError($page, 'The reports API URL is not configured.');
            return;
        }

        $page.on('submit', SELECTORS.form, function (event) {
            event.preventDefault();
            state.page = 1;
            loadReport();
        });

        $page.on('click', SELECTORS.reset, function (event) {
            event.preventDefault();

            $page.find(SELECTORS.startDate).val('');
            $page.find(SELECTORS.endDate).val('');
            $page.find(SELECTORS.status).val('');

            state.page = 1;
            loadReport();
        });

        $page.on('click', SELECTORS.refresh, function (event) {
            event.preventDefault();
            loadReport();
        });

        $page.on('click', SELECTORS.previous, function (event) {
            event.preventDefault();

            if (state.page > 1) {
                state.page -= 1;
                loadReport();
            }
        });

        $page.on('click', SELECTORS.next, function (event) {
            event.preventDefault();

            if (!$(this).prop('disabled')) {
                state.page += 1;
                loadReport();
            }
        });

        $page.on('change', SELECTORS.type, function () {
            state.page = 1;
            loadReport();
        });

        /**
         * Load the selected report from the API.
         */
        function loadReport() {
            const type = String($page.find(SELECTORS.type).val() || '');
            const startDate = String($page.find(SELECTORS.startDate).val() || '');
            const endDate = String($page.find(SELECTORS.endDate).val() || '');
            const status = String($page.find(SELECTORS.status).val() || '');

            if (!REPORT_TYPES.includes(type)) {
                showError($page, 'Please select a valid report type.');
                return;
            }

            if (startDate && endDate && startDate > endDate) {
                showError($page, 'The start date must not be after the end date.');
                return;
            }

            const requestData = {
                type: type,
                page: state.page,
                limit: state.limit
            };

            if (startDate) {
                requestData.start_date = startDate;
            }

            if (endDate) {
                requestData.end_date = endDate;
            }

            if (status) {
                requestData.status = status;
            }

            const requestId = ++state.requestId;

            if (state.request && state.request.readyState !== 4) {
                state.request.abort();
            }

            clearError($page);
            setLoading($page, true);

            const request = $.ajax({
                url: apiUrl,
                method: 'GET',
                data: requestData,
                dataType: 'json',
                cache: false
            });

            state.request = request;

            request.done(function (response) {
                if (requestId !== state.requestId) {
                    return;
                }

                if (!response || response.success !== true) {
                    showError(
                        $page,
                        getErrorMessage(response, 'Unable to load the report.')
                    );
                    return;
                }

                const data = response.data || {};
                const summary = data.summary || {};
                const items = Array.isArray(data.items) ? data.items : [];
                const pagination = data.pagination || {};

                renderSummary($page, summary);
                renderRows($page, items);
                renderPagination($page, pagination, state);

                $page.find(SELECTORS.summaryCaption).text(
                    'Report: ' + formatLabel(type)
                );

                const total = toNonNegativeInteger(pagination.total);

                $page.find(SELECTORS.resultCount).text(
                    total + (total === 1 ? ' result' : ' results')
                );
            });

            request.fail(function (xhr, textStatus) {
                if (textStatus === 'abort' || requestId !== state.requestId) {
                    return;
                }

                showError(
                    $page,
                    getErrorMessage(
                        xhr.responseJSON,
                        'Unable to load the report. Please try again.'
                    )
                );
            });

            request.always(function () {
                if (requestId !== state.requestId) {
                    return;
                }

                setLoading($page, false);
                state.request = null;
            });
        }
    }

    /**
     * Resolve a summary metric from supported top-level or nested fields.
     *
     * @param {Object} summary Report summary data.
     * @param {string} key Metric key.
     * @returns {*} Metric value, or null when unavailable.
     */
    function resolveMetric(summary, key) {
        const fields = METRIC_FIELDS[key] || [key];

        for (let index = 0; index < fields.length; index += 1) {
            const field = fields[index];

            if (hasScalarValue(summary, field)) {
                return summary[field];
            }
        }

        const nestedStatus = summary.by_status;

        if (nestedStatus && typeof nestedStatus === 'object') {
            for (let index = 0; index < fields.length; index += 1) {
                const field = fields[index];

                if (hasScalarValue(nestedStatus, field)) {
                    return nestedStatus[field];
                }
            }
        }

        return null;
    }

    /**
     * Check whether an object contains a usable scalar value.
     *
     * @param {Object} source Object to inspect.
     * @param {string} field Field name.
     * @returns {boolean} Whether the field contains a scalar value.
     */
    function hasScalarValue(source, field) {
        return Object.prototype.hasOwnProperty.call(source, field)
            && source[field] !== null
            && typeof source[field] !== 'undefined'
            && typeof source[field] !== 'object';
    }

    /**
     * Render summary metrics.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Object} summary Report summary data.
     */
    function renderSummary($page, summary) {
        $page.find(SELECTORS.metric).each(function () {
            const $metric = $(this);
            const key = String($metric.attr('data-reports-metric') || '');
            const value = resolveMetric(summary, key);

            $metric.text(value === null ? '—' : formatValue(value));
        });
    }

    /**
     * Render report rows with safely escaped text.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Array<Object>} items Report result rows.
     */
    function renderRows($page, items) {
        const $head = $page.find(SELECTORS.tableHead).first();
        const $body = $page.find(SELECTORS.tableBody).first();
        const $empty = $page.find(SELECTORS.empty).first();

        $head.empty();
        $body.empty();

        if (items.length === 0) {
            $head.append(
                $('<tr>').append(
                    $('<th>', {
                        scope: 'col',
                        text: 'Report details'
                    }),
                    $('<th>', {
                        scope: 'col',
                        text: 'Values'
                    })
                )
            );

            $body.append(
                $('<tr>').append(
                    $('<td>', {
                        colspan: 2,
                        class: 'text-center text-muted py-4',
                        text: 'No report records found.'
                    })
                )
            );

            $empty.removeClass('d-none').prop('hidden', false).show();
            return;
        }

        $empty.addClass('d-none').prop('hidden', true).hide();

        const columns = Object.keys(items[0]);

        $head.append(
            $('<tr>').append(
                $('<th>', { scope: 'col', text: 'Report details' }),
                $('<th>', { scope: 'col', text: 'Values' })
            )
        );

        items.forEach(function (item) {
            const $row = $('<tr>');
            const $details = $('<td>');
            const $values = $('<td>');

            columns.forEach(function (column) {
                $('<div>')
                    .append(
                        $('<span>', {
                            class: 'fw-semibold',
                            text: formatLabel(column) + ': '
                        }),
                        document.createTextNode(formatValue(item[column]))
                    )
                    .appendTo($values);
            });

            $details.text(
                columns.length > 0 ? formatValue(item[columns[0]]) : '—'
            );

            $row.append($details, $values);
            $body.append($row);
        });
    }

    /**
     * Render previous/next controls and pagination text.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Object} pagination API pagination metadata.
     * @param {Object} state Current request state.
     */
    function renderPagination($page, pagination, state) {
        const page = Math.max(
            1,
            toNonNegativeInteger(pagination.page) || state.page
        );
        const totalPages = toNonNegativeInteger(pagination.total_pages);
        const total = toNonNegativeInteger(pagination.total);

        state.page = page;

        const hasPrevious = typeof pagination.has_previous_page === 'boolean'
            ? pagination.has_previous_page
            : page > 1;

        const hasNext = typeof pagination.has_next_page === 'boolean'
            ? pagination.has_next_page
            : page < totalPages;

        $page.find(SELECTORS.previous)
            .prop('disabled', !hasPrevious)
            .closest('.page-item')
            .toggleClass('disabled', !hasPrevious);

        $page.find(SELECTORS.next)
            .prop('disabled', !hasNext)
            .closest('.page-item')
            .toggleClass('disabled', !hasNext);

        $page.find(SELECTORS.paginationInfo).text(
            'Page ' + page + ' of ' + Math.max(1, totalPages)
                + ' · ' + total + (total === 1 ? ' result' : ' results')
        );
    }

    /**
     * Toggle the loading indicator and action buttons.
     *
     * @param {jQuery} $page Reports page root.
     * @param {boolean} loading Whether a request is running.
     */
    function setLoading($page, loading) {
        $page.find(SELECTORS.loading)
            .toggleClass('d-none', !loading)
            .prop('hidden', !loading)
            .toggle(loading);

        $page.find(SELECTORS.apply + ', ' + SELECTORS.refresh)
            .prop('disabled', loading);
    }

    /**
     * Display an API or validation error.
     *
     * @param {jQuery} $page Reports page root.
     * @param {string} message Error message.
     */
    function showError($page, message) {
        $page.find(SELECTORS.error)
            .text(message)
            .removeClass('d-none')
            .prop('hidden', false)
            .show();
    }

    /**
     * Clear the error alert.
     *
     * @param {jQuery} $page Reports page root.
     */
    function clearError($page) {
        $page.find(SELECTORS.error)
            .empty()
            .addClass('d-none')
            .prop('hidden', true)
            .hide();
    }

    /**
     * Read an error message from the API response.
     *
     * @param {*} response API response body.
     * @param {string} fallback Default message.
     * @returns {string} Error message.
     */
    function getErrorMessage(response, fallback) {
        if (
            response
            && response.error
            && typeof response.error.message === 'string'
            && response.error.message.trim() !== ''
        ) {
            return response.error.message;
        }

        return fallback;
    }

    /**
     * Format a field name for display.
     *
     * @param {string} value Field name.
     * @returns {string} Readable label.
     */
    function formatLabel(value) {
        return String(value)
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (character) {
                return character.toUpperCase();
            });
    }

    /**
     * Format a report value.
     *
     * @param {*} value Value returned by the API.
     * @returns {string} Displayable value.
     */
    function formatValue(value) {
        if (value === null || typeof value === 'undefined' || value === '') {
            return '—';
        }

        if (typeof value === 'boolean') {
            return value ? 'Yes' : 'No';
        }

        if (typeof value === 'object') {
            return JSON.stringify(value);
        }

        return String(value);
    }

    /**
     * Convert a value to a non-negative integer.
     *
     * @param {*} value Candidate numeric value.
     * @returns {number} Non-negative integer or zero.
     */
    function toNonNegativeInteger(value) {
        const number = Number(value);

        return Number.isFinite(number) && number >= 0
            ? Math.floor(number)
            : 0;
    }

    $(function () {
        $(SELECTORS.page).each(function () {
            initialize($(this));
        });
    });
})(jQuery);