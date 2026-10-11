(function ($) {
    'use strict';

    const SELECTORS = {
        page: '[data-reports-page]',
        type: '[data-reports-type]',
        startDate: '[data-reports-start-date], [data-reports-start-date-filter]',
        endDate: '[data-reports-end-date], [data-reports-end-date-filter]',
        status: '[data-reports-status], [data-reports-status-filter]',
        apply: '[data-reports-apply]',
        reset: '[data-reports-reset]',
        refresh: '[data-reports-refresh]',
        loading: '[data-reports-loading]',
        empty: '[data-reports-empty]',
        error: '[data-reports-error]',
        tableHead: '[data-reports-table-head], [data-reports-results-head]',
        tableBody: '[data-reports-table-body], [data-reports-results]',
        previous: '[data-reports-previous], [data-reports-prev]',
        next: '[data-reports-next]',
        pageLabel: '[data-reports-page-label]',
        total: '[data-report-metric="total"], [data-summary-total]',
        approved: '[data-report-metric="approved"], [data-summary-approved]',
        pending: '[data-report-metric="pending"], [data-summary-pending]',
        rejected: '[data-report-metric="rejected"], [data-summary-rejected]'
    };

    const REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'approvals',
        'peak_hours'
    ];

    const METRICS = {
        total: ['total', 'total_bookings', 'total_resources', 'total_approvals'],
        approved: ['approved', 'approved_bookings', 'approved_approvals'],
        pending: ['pending', 'pending_bookings', 'pending_approvals'],
        rejected: ['rejected', 'rejected_bookings', 'rejected_approvals']
    };

    /**
     * Initialize the reports page.
     *
     * @param {jQuery} $page Reports page root.
     */
    function initialize($page) {
        const baseUrl = String($page.attr('data-api-url') || '').replace(/\/+$/, '');
        const apiUrl = baseUrl.endsWith('/api/reports')
            ? baseUrl
            : baseUrl + '/api/reports';

        const state = {
            page: 1,
            limit: 20,
            request: null
        };

        if (!baseUrl) {
            showError($page, 'The reports API URL is not configured.');
            return;
        }

        $page.on('click', SELECTORS.apply, function (event) {
            event.preventDefault();
            state.page = 1;
            loadReport();
        });

        $page.on('click', SELECTORS.refresh, function (event) {
            event.preventDefault();
            loadReport();
        });

        $page.on('click', SELECTORS.reset, function (event) {
            event.preventDefault();

            $page.find(SELECTORS.startDate).first().val('');
            $page.find(SELECTORS.endDate).first().val('');
            $page.find(SELECTORS.status).first().val('');

            state.page = 1;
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

            const $button = $(this);

            if (!$button.prop('disabled')) {
                state.page += 1;
                loadReport();
            }
        });

        $page.on('change', SELECTORS.type, function () {
            state.page = 1;
            loadReport();
        });

        /**
         * Request the selected report and its current page.
         */
        function loadReport() {
            const type = String($page.find(SELECTORS.type).first().val() || '');

            if (!REPORT_TYPES.includes(type)) {
                showError($page, 'Please select a valid report type.');
                return;
            }

            const requestData = {
                type: type,
                page: state.page,
                limit: state.limit
            };

            const startDate = String(
                $page.find(SELECTORS.startDate).first().val() || ''
            ).trim();

            const endDate = String(
                $page.find(SELECTORS.endDate).first().val() || ''
            ).trim();

            const status = String(
                $page.find(SELECTORS.status).first().val() || ''
            ).trim();

            if (startDate) {
                requestData.start_date = startDate;
            }

            if (endDate) {
                requestData.end_date = endDate;
            }

            if (status) {
                requestData.status = status;
            }

            if (startDate && endDate && startDate > endDate) {
                showError($page, 'The start date must not be after the end date.');
                return;
            }

            if (state.request && state.request.readyState !== 4) {
                state.request.abort();
            }

            setLoading($page, true);
            clearError($page);

            state.request = $.ajax({
                url: apiUrl,
                method: 'GET',
                data: requestData,
                dataType: 'json',
                cache: false
            })
                .done(function (response) {
                    if (!response || response.success !== true) {
                        showError(
                            $page,
                            getErrorMessage(response, 'Unable to load the report.')
                        );
                        return;
                    }

                    const data = response.data || {};

                    renderSummary($page, data.summary || {});
                    renderRows($page, data.items || []);
                    renderPagination($page, data.pagination || {}, state);
                })
                .fail(function (xhr, textStatus) {
                    if (textStatus === 'abort') {
                        return;
                    }

                    showError(
                        $page,
                        getErrorMessage(
                            xhr.responseJSON,
                            'Unable to load the report. Please try again.'
                        )
                    );
                })
                .always(function () {
                    setLoading($page, false);
                    state.request = null;
                });
        }

        loadReport();
    }

    /**
     * Update the report summary metrics.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Object} summary Report summary values.
     */
    function renderSummary($page, summary) {
        Object.keys(METRICS).forEach(function (metric) {
            const value = findMetric(summary, METRICS[metric]);
            const selectors = {
                total: SELECTORS.total,
                approved: SELECTORS.approved,
                pending: SELECTORS.pending,
                rejected: SELECTORS.rejected
            };

            $page.find(selectors[metric]).text(
                value === null ? '—' : formatValue(value)
            );
        });
    }

    /**
     * Find the first matching summary field.
     *
     * @param {Object} summary Report summary.
     * @param {string[]} candidates Candidate field names.
     * @returns {*} Metric value or null.
     */
    function findMetric(summary, candidates) {
        for (let index = 0; index < candidates.length; index += 1) {
            const key = candidates[index];

            if (
                Object.prototype.hasOwnProperty.call(summary, key)
                && summary[key] !== null
                && typeof summary[key] !== 'object'
            ) {
                return summary[key];
            }
        }

        return null;
    }

    /**
     * Render report rows using the fields returned by the API.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Array} items Report rows.
     */
    function renderRows($page, items) {
        const $head = $page.find(SELECTORS.tableHead).first();
        const $body = $page.find(SELECTORS.tableBody).first();
        const $empty = $page.find(SELECTORS.empty).first();

        $head.empty();
        $body.empty();

        if (!Array.isArray(items) || items.length === 0) {
            $empty.removeClass('d-none').show();
            return;
        }

        $empty.addClass('d-none').hide();

        const columns = Object.keys(items[0]);

        const $headerRow = $('<tr>');

        columns.forEach(function (column) {
            $('<th>')
                .attr('scope', 'col')
                .text(formatLabel(column))
                .appendTo($headerRow);
        });

        $head.append($headerRow);

        items.forEach(function (item) {
            const $row = $('<tr>');

            columns.forEach(function (column) {
                $('<td>')
                    .text(formatValue(item[column]))
                    .appendTo($row);
            });

            $body.append($row);
        });
    }

    /**
     * Render pagination controls.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Object} pagination Pagination metadata.
     * @param {Object} state Current page state.
     */
    function renderPagination($page, pagination, state) {
        const page = Math.max(1, Number(pagination.page) || state.page);
        const totalPages = Math.max(0, Number(pagination.total_pages) || 0);
        const total = Math.max(0, Number(pagination.total) || 0);

        state.page = page;

        const hasPrevious = pagination.has_previous_page === true || page > 1;
        const hasNext = pagination.has_next_page === true
            || (totalPages > 0 && page < totalPages);

        $page.find(SELECTORS.previous).prop('disabled', !hasPrevious);
        $page.find(SELECTORS.next).prop('disabled', !hasNext);

        $page.find(SELECTORS.pageLabel).text(
            total === 0
                ? 'Page 1 of 1 · 0 results'
                : 'Page ' + page + ' of ' + Math.max(1, totalPages)
                    + ' · ' + total + ' results'
        );
    }

    /**
     * Toggle loading indicators and prevent duplicate submissions.
     *
     * @param {jQuery} $page Reports page root.
     * @param {boolean} loading Whether a request is running.
     */
    function setLoading($page, loading) {
        $page.find(SELECTORS.loading)
            .toggleClass('d-none', !loading)
            .toggle(loading);

        $page.find(SELECTORS.apply + ', ' + SELECTORS.refresh)
            .prop('disabled', loading);
    }

    /**
     * Display an error message safely.
     *
     * @param {jQuery} $page Reports page root.
     * @param {string} message Error message.
     */
    function showError($page, message) {
        $page.find(SELECTORS.error)
            .text(message)
            .removeClass('d-none')
            .show();
    }

    /**
     * Clear the report error message.
     *
     * @param {jQuery} $page Reports page root.
     */
    function clearError($page) {
        $page.find(SELECTORS.error)
            .empty()
            .addClass('d-none')
            .hide();
    }

    /**
     * Extract a safe message from an API error response.
     *
     * @param {*} response API response.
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
     * Convert a field name into a readable table heading.
     *
     * @param {string} value Field name.
     * @returns {string} Readable heading.
     */
    function formatLabel(value) {
        return String(value)
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (character) {
                return character.toUpperCase();
            });
    }

    /**
     * Format a report value without interpreting it as HTML.
     *
     * @param {*} value Report value.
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

    $(function () {
        $(SELECTORS.page).each(function () {
            initialize($(this));
        });
    });
})(jQuery);