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
        exportExcel: '[data-reports-export-excel]',
        exportPdf: '[data-reports-export-pdf]',
        exportSpinner: '[data-reports-export-spinner]',
        exportSuccess: '[data-reports-export-success]',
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
        'user_activity',
        'approvals',
        'peak_hours'
    ];

    const EXPORT_FORMATS = {
        excel: {
            endpoint: '/export/excel',
            extension: 'xlsx',
            contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            label: 'Excel'
        },
        pdf: {
            endpoint: '/export/pdf',
            extension: 'pdf',
            contentType: 'application/pdf',
            label: 'PDF'
        }
    };

    const METRIC_FIELDS = {
        total: [
            'total',
            'total_bookings',
            'total_resources',
            'total_approvals',
            'total_records',
            'total_peak_slots',
            'occupied_peak_slots',
            'active_peak_bookings',
            'total_activities'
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

    const REPORT_SUMMARY_CONFIG = {
        resource_utilization: {
            labels: {
                total: 'Total resources',
                approved: 'Resources with bookings',
                pending: 'Resources without bookings',
                rejected: 'Occupied slots'
            },
            fields: {
                total: ['total_resources'],
                approved: ['resources_with_bookings'],
                pending: ['resources_without_bookings'],
                rejected: ['occupied_slots']
            }
        },
        user_activity: {
            labels: {
                total: 'Total activities',
                approved: 'Unique users',
                pending: 'Unique actions'
            },
            fields: {
                total: ['total_activities'],
                approved: ['distinct_users'],
                pending: ['distinct_actions']
            },
            hidden: ['rejected']
        },
        peak_hours: {
            labels: {
                total: 'Total peak slots',
                approved: 'Occupied peak slots',
                pending: 'Active peak bookings',
                rejected: 'Users over weekly limit'
            },
            fields: {
                total: ['total_peak_slots'],
                approved: ['occupied_peak_slots'],
                pending: ['active_peak_bookings'],
                rejected: ['users_over_limit']
            }
        }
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
            requestId: 0,
            exportRequest: null,
            exportRequestId: 0,
            exportingFormat: null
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

            $page.find(SELECTORS.type).val('bookings');
            $page.find(SELECTORS.startDate).val('');
            $page.find(SELECTORS.endDate).val('');
            $page.find(SELECTORS.status).val('');

            updateFilterAvailability();

            state.page = 1;
            loadReport();
        });

        $page.on('click', SELECTORS.refresh, function (event) {
            event.preventDefault();
            loadReport();
        });

        $page.on('click', SELECTORS.exportExcel, function (event) {
            event.preventDefault();
            exportReport('excel');
        });

        $page.on('click', SELECTORS.exportPdf, function (event) {
            event.preventDefault();
            exportReport('pdf');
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
            updateFilterAvailability();
            loadReport();
        });

        updateFilterAvailability();

        /**
         * Enable only filters supported by the selected report type.
         */
        function updateFilterAvailability() {
            const userActivity = $page.find(SELECTORS.type).val() === 'user_activity';
            const $status = $page.find(SELECTORS.status);

            $status.prop('disabled', userActivity);

            if (userActivity) {
                $status.val('');
            }
        }

        /**
         * Read the currently selected report filters.
         *
         * @returns {Object} Report type and active filters.
         */
        function readFilters() {
            const filters = {
                type: String($page.find(SELECTORS.type).val() || '')
            };

            const startDate = String(
                $page.find(SELECTORS.startDate).val() || ''
            );

            const endDate = String(
                $page.find(SELECTORS.endDate).val() || ''
            );

            const status = String(
                $page.find(SELECTORS.status).val() || ''
            );

            if (startDate) {
                filters.start_date = startDate;
            }

            if (endDate) {
                filters.end_date = endDate;
            }

            if (status) {
                filters.status = status;
            }

            return filters;
        }

        /**
         * Validate the current report type and date range.
         *
         * @param {Object} filters Selected report filters.
         * @returns {boolean} Whether the filters are valid.
         */
        function validateFilters(filters) {
            if (!REPORT_TYPES.includes(filters.type)) {
                showError($page, 'Please select a valid report type.');
                return false;
            }

            if (
                filters.start_date
                && filters.end_date
                && filters.start_date > filters.end_date
            ) {
                showError(
                    $page,
                    'The start date must not be after the end date.'
                );
                return false;
            }

            return true;
        }

        /**
         * Load the selected report from the API.
         */
        function loadReport() {
            const filters = readFilters();

            if (!validateFilters(filters)) {
                return;
            }

            const requestData = Object.assign({}, filters, {
                page: state.page,
                limit: state.limit
            });

            const requestId = ++state.requestId;

            if (state.request && state.request.readyState !== 4) {
                state.request.abort();
            }

            clearError($page);
            clearExportSuccess($page);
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
                        getErrorMessage(
                            response,
                            'Unable to load the report.'
                        )
                    );
                    return;
                }

                const data = response.data || {};
                const summary = data.summary || {};
                const items = Array.isArray(data.items) ? data.items : [];
                const pagination = data.pagination || {};

                renderSummary($page, summary, filters.type);
                renderRows($page, items);
                renderPagination($page, pagination, state);

                $page.find(SELECTORS.summaryCaption).text(
                    'Report: ' + formatLabel(filters.type)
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

        /**
         * Request and download a complete Excel or PDF report.
         *
         * @param {'excel'|'pdf'} format Export format.
         */
        function exportReport(format) {
            const exportConfig = EXPORT_FORMATS[format];

            if (
                !exportConfig
                || state.exportRequest
                || state.exportingFormat !== null
            ) {
                return;
            }

            const filters = readFilters();

            if (!validateFilters(filters)) {
                return;
            }

            const requestId = ++state.exportRequestId;
            const endpoint = apiUrl + exportConfig.endpoint;

            clearError($page);
            clearExportSuccess($page);
            setExportLoading($page, format);

            const request = $.ajax({
                url: endpoint,
                method: 'GET',
                data: filters,
                cache: false,
                xhrFields: {
                    responseType: 'blob'
                }
            });

            state.exportRequest = request;
            state.exportingFormat = format;

            request.done(function (blob, textStatus, xhr) {
                if (requestId !== state.exportRequestId) {
                    return;
                }

                const contentType = String(
                    xhr.getResponseHeader('Content-Type') || ''
                ).toLowerCase();

                if (
                    contentType.includes('application/json')
                    || contentType.includes('text/json')
                ) {
                    readBlobText(blob).then(function (body) {
                        if (requestId !== state.exportRequestId) {
                            return;
                        }

                        showError(
                            $page,
                            getErrorMessage(
                                parseJson(body),
                                'The server returned an error instead of an export file.'
                            )
                        );
                    });

                    return;
                }

                if (
                    !blob
                    || typeof blob.size !== 'number'
                    || blob.size === 0
                ) {
                    showError(
                        $page,
                        'The server returned an empty export file.'
                    );
                    return;
                }

                if (
                    contentType
                    && !contentType.includes(exportConfig.contentType)
                    && !contentType.includes('application/octet-stream')
                ) {
                    showError(
                        $page,
                        'The server returned an unexpected file format.'
                    );
                    return;
                }

                const filename = getDownloadFilename(
                    xhr.getResponseHeader('Content-Disposition'),
                    filters.type,
                    exportConfig
                );

                try {
                    downloadBlob(blob, filename);

                    showExportSuccess(
                        $page,
                        exportConfig.label + ' report download started.'
                    );
                } catch (error) {
                    showError(
                        $page,
                        'The export was generated but could not be downloaded in this browser.'
                    );
                }
            });

            request.fail(function (xhr, textStatus) {
                if (textStatus === 'abort' || requestId !== state.exportRequestId) {
                    return;
                }

                const fallback = 'Unable to export the report. Please try again.';

                if (xhr.response && typeof xhr.response.text === 'function') {
                    readBlobText(xhr.response).then(function (body) {
                        if (requestId !== state.exportRequestId) {
                            return;
                        }

                        showError(
                            $page,
                            getErrorMessage(
                                parseJson(body),
                                getErrorMessage(xhr.responseJSON, fallback)
                            )
                        );
                    });

                    return;
                }

                showError(
                    $page,
                    getErrorMessage(xhr.responseJSON, fallback)
                );
            });

            request.always(function () {
                if (requestId !== state.exportRequestId) {
                    return;
                }

                state.exportRequest = null;
                state.exportingFormat = null;
                setExportLoading($page, null);
            });
        }
    }

    /**
     * Resolve a summary metric from report-specific or standard fields.
     *
     * @param {Object} summary Report summary data.
     * @param {string} key Metric key.
     * @param {string} type Report type.
     * @returns {*} Metric value, or null when unavailable.
     */
    function resolveMetric(summary, key, type) {
        const reportConfig = REPORT_SUMMARY_CONFIG[type] || {};
        const fields = reportConfig.fields && reportConfig.fields[key]
            ? reportConfig.fields[key]
            : METRIC_FIELDS[key] || [key];

        for (let index = 0; index < fields.length; index += 1) {
            const field = fields[index];

            if (hasScalarValue(summary, field)) {
                return summary[field];
            }
        }

        const nestedStatus = summary.by_status;

        if (Array.isArray(nestedStatus)) {
            for (let index = 0; index < nestedStatus.length; index += 1) {
                const entry = nestedStatus[index];

                if (
                    entry
                    && String(entry.group_id || '').toLowerCase() === key
                    && hasScalarValue(entry, 'total_records')
                ) {
                    return entry.total_records;
                }
            }
        } else if (nestedStatus && typeof nestedStatus === 'object') {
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
     * Render summary metrics for the selected report type.
     *
     * @param {jQuery} $page Reports page root.
     * @param {Object} summary Report summary data.
     * @param {string} type Selected report type.
     */
    function renderSummary($page, summary, type) {
        const reportConfig = REPORT_SUMMARY_CONFIG[type] || {};
        const labels = reportConfig.labels || {
            total: 'Total records',
            approved: 'Approved',
            pending: 'Pending',
            rejected: 'Rejected'
        };
        const hidden = reportConfig.hidden || [];

        $page.find(SELECTORS.metric).each(function () {
            const $metric = $(this);
            const key = String($metric.attr('data-reports-metric') || '');
            const value = resolveMetric(summary, key, type);

            $metric.text(value === null ? '—' : formatValue(value));
        });

        $page.find('[data-reports-summary-card]').each(function () {
            const $card = $(this);
            const key = String(
                $card.attr('data-reports-summary-card') || ''
            );

            $card.toggle(!hidden.includes(key));

            const label = labels[key];

            if (label) {
                $card.find('[data-reports-metric-label]').text(label);
            }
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
     * Toggle the report loading indicator and filter action buttons.
     *
     * @param {jQuery} $page Reports page root.
     * @param {boolean} loading Whether a report request is running.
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
     * Toggle export buttons and the matching format spinner.
     *
     * @param {jQuery} $page Reports page root.
     * @param {string|null} format Format currently being exported.
     */
    function setExportLoading($page, format) {
        const loading = format !== null;

        $page.find(SELECTORS.exportExcel + ', ' + SELECTORS.exportPdf)
            .prop('disabled', loading);

        $page.find(SELECTORS.exportSpinner).each(function () {
            const $spinner = $(this);
            const spinnerFormat = String(
                $spinner.attr('data-reports-export-spinner') || ''
            );

            const visible = loading && spinnerFormat === format;

            $spinner
                .toggleClass('d-none', !visible)
                .prop('hidden', !visible);
        });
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
     * Display a successful export status.
     *
     * @param {jQuery} $page Reports page root.
     * @param {string} message Status message.
     */
    function showExportSuccess($page, message) {
        $page.find(SELECTORS.exportSuccess)
            .text(message)
            .removeClass('d-none')
            .prop('hidden', false)
            .show();
    }

    /**
     * Clear the export success alert.
     *
     * @param {jQuery} $page Reports page root.
     */
    function clearExportSuccess($page) {
        $page.find(SELECTORS.exportSuccess)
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
     * Read text from a Blob without assuming its content is JSON.
     *
     * @param {*} blob Response body.
     * @returns {Promise<string>} Blob text or an empty string.
     */
    function readBlobText(blob) {
        if (blob && typeof blob.text === 'function') {
            return blob.text().catch(function () {
                return '';
            });
        }

        return Promise.resolve('');
    }

    /**
     * Parse a JSON string safely.
     *
     * @param {string} value JSON response text.
     * @returns {*} Parsed value, or null if invalid.
     */
    function parseJson(value) {
        if (!value) {
            return null;
        }

        try {
            return JSON.parse(value);
        } catch (error) {
            return null;
        }
    }

    /**
     * Resolve a safe filename from Content-Disposition.
     *
     * @param {string|null} disposition Response Content-Disposition header.
     * @param {string} reportType Report type used for the fallback name.
     * @param {Object} config Export format configuration.
     * @returns {string} Download filename.
     */
    function getDownloadFilename(disposition, reportType, config) {
        const header = String(disposition || '');
        let filename = '';

        const encodedMatch = header.match(
            /filename\*\s*=\s*UTF-8''([^;]+)/i
        );

        if (encodedMatch) {
            try {
                filename = decodeURIComponent(
                    encodedMatch[1].trim().replace(/^["']|["']$/g, '')
                );
            } catch (error) {
                filename = '';
            }
        }

        if (!filename) {
            const regularMatch = header.match(
                /filename\s*=\s*(?:"([^"]+)"|([^;]+))/i
            );

            if (regularMatch) {
                filename = (regularMatch[1] || regularMatch[2] || '').trim();
            }
        }

        filename = filename
            .replace(/[\\/:*?"<>|\u0000-\u001f]/g, '_')
            .replace(/^\.+/, '')
            .trim();

        const expectedExtension = '.' + config.extension;

        if (
            !filename
            || !filename.toLowerCase().endsWith(expectedExtension)
        ) {
            filename = String(reportType || 'report')
                .replace(/[^a-zA-Z0-9_-]/g, '_')
                + '-report'
                + expectedExtension;
        }

        return filename;
    }

    /**
     * Trigger a browser download from a binary Blob.
     *
     * @param {Blob} blob Binary export response.
     * @param {string} filename Download filename.
     */
    function downloadBlob(blob, filename) {
        const objectUrl = window.URL.createObjectURL(blob);
        const anchor = document.createElement('a');

        anchor.href = objectUrl;
        anchor.download = filename;
        anchor.style.display = 'none';

        document.body.appendChild(anchor);

        try {
            anchor.click();
        } finally {
            anchor.remove();

            window.setTimeout(function () {
                window.URL.revokeObjectURL(objectUrl);
            }, 1000);
        }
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