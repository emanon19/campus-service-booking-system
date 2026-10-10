(function () {
    'use strict';

    const root = document.getElementById('auditLogsPage');

    if (!root || !window.App || !window.App.Core) {
        return;
    }

    const { Ajax, Response } = window.App.Core;

    if (!Ajax || typeof Ajax.get !== 'function' || !Response || typeof Response.handle !== 'function') {
        return;
    }

    const apiUrl = root.dataset.apiUrl;
    const pageUrl = root.dataset.pageUrl;

    const elements = {
        form: document.getElementById('auditFiltersForm'),
        actorId: document.getElementById('auditActorId'),
        action: document.getElementById('auditAction'),
        entityType: document.getElementById('auditEntityType'),
        entityId: document.getElementById('auditEntityId'),
        dateFrom: document.getElementById('auditDateFrom'),
        dateTo: document.getElementById('auditDateTo'),
        perPage: document.getElementById('auditPerPage'),
        refresh: document.getElementById('auditRefreshButton'),
        clear: document.getElementById('auditClearFilters'),
        alert: document.getElementById('auditAlert'),
        loading: document.getElementById('auditLoading'),
        empty: document.getElementById('auditEmpty'),
        tableContainer: document.getElementById('auditTableContainer'),
        tableBody: document.getElementById('auditTableBody'),
        resultCount: document.getElementById('auditResultCount'),
        paginationSummary: document.getElementById('auditPaginationSummary'),
        pagination: document.getElementById('auditPagination'),
        detailsModal: document.getElementById('auditDetailsModal'),
        detailsTitle: document.getElementById('auditDetailsTitle'),
        detailsContent: document.getElementById('auditDetailsContent')
    };

    const state = {
        page: 1,
        perPage: 20,
        total: 0,
        totalPages: 0,
        request: null,
        requestId: 0
    };

    function createElement(tag, className, text) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined && text !== null) {
            element.textContent = String(text);
        }

        return element;
    }

    function displayValue(value, fallback) {
        if (value === null || value === undefined || value === '') {
            return fallback || '—';
        }

        if (typeof value === 'object') {
            return JSON.stringify(value);
        }

        return String(value);
    }

    function hideAlert() {
        elements.alert.className = 'alert d-none';
        elements.alert.textContent = '';
    }

    function showAlert(message, type) {
        elements.alert.className = 'alert alert-' + (type || 'danger');
        elements.alert.textContent = message || 'An unexpected error occurred.';
    }

    function setLoading(loading) {
        elements.loading.classList.toggle('d-none', !loading);
        elements.refresh.disabled = loading;
        elements.clear.disabled = loading;
        elements.form.querySelectorAll('button, input, select').forEach(function (control) {
            control.disabled = loading;
        });

        if (loading) {
            elements.empty.classList.add('d-none');
            elements.resultCount.textContent = 'Loading…';
        }
    }

    function readFilters() {
        const filters = {
            page: state.page,
            per_page: Number(elements.perPage.value) || 20
        };

        const optionalFilters = {
            user_id: elements.actorId.value.trim(),
            action: elements.action.value.trim(),
            entity_type: elements.entityType.value.trim(),
            entity_id: elements.entityId.value.trim(),
            from: elements.dateFrom.value,
            to: elements.dateTo.value
        };

        Object.keys(optionalFilters).forEach(function (key) {
            if (optionalFilters[key] !== '') {
                filters[key] = optionalFilters[key];
            }
        });

        return filters;
    }

    function updatePageUrl(filters) {
        if (!pageUrl || !window.history || typeof window.history.replaceState !== 'function') {
            return;
        }

        const query = new URLSearchParams();

        Object.keys(filters).forEach(function (key) {
            if (filters[key] !== undefined && filters[key] !== '') {
                query.set(key, String(filters[key]));
            }
        });

        const suffix = query.toString();
        window.history.replaceState(
            null,
            '',
            pageUrl + (suffix ? '?' + suffix : '')
        );
    }

    function restoreFiltersFromUrl() {
        const query = new URLSearchParams(window.location.search);

        const stringFields = {
            user_id: elements.actorId,
            action: elements.action,
            entity_type: elements.entityType,
            entity_id: elements.entityId,
            from: elements.dateFrom,
            to: elements.dateTo
        };

        Object.keys(stringFields).forEach(function (key) {
            const value = query.get(key);

            if (value !== null) {
                stringFields[key].value = value;
            }
        });

        const perPage = Number(query.get('per_page'));

        if ([10, 20, 50, 100].includes(perPage)) {
            elements.perPage.value = String(perPage);
            state.perPage = perPage;
        }

        const page = Number(query.get('page'));

        if (Number.isInteger(page) && page > 0) {
            state.page = page;
        }
    }

    function clearTable() {
        elements.tableBody.replaceChildren();
        elements.pagination.replaceChildren();
    }

    function renderDetails(item) {
        const details = {
            id: item.id ?? null,
            user_id: item.user_id ?? null,
            action: item.action ?? null,
            entity_type: item.entity_type ?? null,
            entity_id: item.entity_id ?? null,
            created_at: item.created_at ?? null,
            ip_address: item.ip_address ?? null,
            user_agent: item.user_agent ?? null,
            old_data: item.old_data ?? null,
            new_data: item.new_data ?? null
        };

        elements.detailsTitle.textContent = 'Audit entry #' + displayValue(item.id, '—');
        elements.detailsContent.textContent = JSON.stringify(details, null, 2);

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal
                .getOrCreateInstance(elements.detailsModal)
                .show();
        } else {
            showAlert('The details dialog could not be opened because Bootstrap is unavailable.', 'warning');
        }
    }

    function addCell(row, value) {
        const cell = createElement('td', '', displayValue(value));
        row.appendChild(cell);
        return cell;
    }

    function renderRows(items) {
        clearTable();

        items.forEach(function (item) {
            const row = document.createElement('tr');

            addCell(row, item.created_at ?? item.createdAt);
            addCell(
                row,
                item.actor_name
                    ?? item.user_name
                    ?? item.user_email
                    ?? item.email
                    ?? (item.user_id !== null && item.user_id !== undefined
                        ? 'User #' + item.user_id
                        : 'System')
            );
            addCell(row, item.action);
            addCell(row, item.entity_type);
            addCell(row, item.entity_id);
            addCell(row, item.ip_address);

            const detailsCell = document.createElement('td');
            const detailsButton = createElement('button', 'btn btn-sm btn-outline-primary', 'View');
            detailsButton.type = 'button';
            detailsButton.addEventListener('click', function () {
                renderDetails(item);
            });

            detailsCell.appendChild(detailsButton);
            row.appendChild(detailsCell);
            elements.tableBody.appendChild(row);
        });

        const hasRows = items.length > 0;

        elements.tableContainer.classList.toggle('d-none', !hasRows);
        elements.empty.classList.toggle('d-none', hasRows);
    }

    function addPaginationButton(label, page, disabled, active, ariaLabel) {
        const item = createElement('li', 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : ''));
        const button = createElement('button', 'page-link', label);

        button.type = 'button';
        button.disabled = disabled;

        if (ariaLabel) {
            button.setAttribute('aria-label', ariaLabel);
        }

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', function () {
            if (disabled || page === state.page) {
                return;
            }

            state.page = page;
            loadLogs();
        });

        item.appendChild(button);
        elements.pagination.appendChild(item);
    }

    function renderPagination(pagination) {
        state.page = Number(pagination.page) || 1;
        state.perPage = Number(pagination.per_page) || 20;
        state.total = Number(pagination.total) || 0;
        state.totalPages = Number(pagination.total_pages) || 0;

        elements.pagination.replaceChildren();

        const totalPages = state.totalPages;

        if (totalPages > 0) {
            addPaginationButton(
                'Previous',
                Math.max(1, state.page - 1),
                state.page <= 1,
                false,
                'Previous page'
            );

            const start = Math.max(1, state.page - 2);
            const end = Math.min(totalPages, state.page + 2);

            for (let page = start; page <= end; page += 1) {
                addPaginationButton(
                    String(page),
                    page,
                    false,
                    page === state.page,
                    'Page ' + page
                );
            }

            addPaginationButton(
                'Next',
                Math.min(totalPages, state.page + 1),
                state.page >= totalPages,
                false,
                'Next page'
            );
        }

        const first = state.total === 0
            ? 0
            : ((state.page - 1) * state.perPage) + 1;
        const last = Math.min(state.page * state.perPage, state.total);

        elements.paginationSummary.textContent =
            'Showing ' + first + '–' + last + ' of ' + state.total
            + ' · Page ' + state.page + ' of ' + totalPages;
    }

    function showRequestError(message) {
        showAlert(message || 'Unable to load audit logs. Please try again.');
        elements.resultCount.textContent = 'Unable to load results';
        elements.tableContainer.classList.add('d-none');
        elements.empty.classList.add('d-none');
        elements.pagination.replaceChildren();
        elements.paginationSummary.textContent = 'Results unavailable';
    }

    function loadLogs() {
        if (!apiUrl) {
            showRequestError('The audit API URL is not configured.');
            return;
        }

        if (state.request && typeof state.request.abort === 'function') {
            state.request.abort();
        }

        const requestId = ++state.requestId;
        const filters = readFilters();

        state.perPage = filters.per_page;
        updatePageUrl(filters);
        hideAlert();
        setLoading(true);

        const request = Ajax.get(apiUrl, filters);
        state.request = request;

        function isCurrentRequest() {
            return requestId === state.requestId;
        }

        Response.handle(request, {
            success: function (response) {
                if (!isCurrentRequest()) {
                    return;
                }

                const data = response && response.data ? response.data : {};
                const items = Array.isArray(data.items) ? data.items : [];
                const pagination = data.pagination && typeof data.pagination === 'object'
                    ? data.pagination
                    : {
                        page: filters.page,
                        per_page: filters.per_page,
                        total: items.length,
                        total_pages: items.length > 0 ? 1 : 0
                    };

                renderRows(items);
                renderPagination(pagination);

                elements.resultCount.textContent =
                    state.total + (state.total === 1 ? ' record' : ' records');
            },
            authentication: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'Please sign in to continue.');
                }
            },
            authorization: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'Administrator access is required.');
                }
            },
            validation: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'One or more filters are invalid.');
                }
            },
            server: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'The server could not load audit logs.');
                }
            },
            network: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'Network error. Check your connection and try again.');
                }
            },
            error: function (response) {
                if (isCurrentRequest()) {
                    showRequestError(Response.getErrorMessage(response) || 'Unable to load audit logs.');
                }
            },
            complete: function () {
                if (isCurrentRequest()) {
                    setLoading(false);
                    state.request = null;
                }
            }
        });
    }

    elements.form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (
            elements.dateFrom.value
            && elements.dateTo.value
            && elements.dateFrom.value > elements.dateTo.value
        ) {
            showAlert('The start date must not be later than the end date.', 'warning');
            return;
        }

        state.page = 1;
        loadLogs();
    });

    elements.clear.addEventListener('click', function () {
        elements.form.reset();
        elements.perPage.value = '20';
        state.page = 1;
        state.perPage = 20;
        loadLogs();
    });

    elements.refresh.addEventListener('click', loadLogs);

    restoreFiltersFromUrl();
    loadLogs();
})();