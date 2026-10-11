'use strict';

(function (window, $) {
    if (!$) {
        throw new Error('Dashboard requires jQuery.');
    }

    const API_PATH = '/api/dashboard';
    let isRefreshing = false;

    const STATUS_CLASSES = {
        approved: 'text-bg-success',
        completed: 'text-bg-success',
        pending: 'text-bg-warning',
        rejected: 'text-bg-danger',
        cancelled: 'text-bg-danger'
    };

    function getBaseUrl() {
        const meta = document.querySelector('meta[name="app-base-url"]');

        return meta && meta.content
            ? meta.content.replace(/\/+$/, '')
            : '';
    }

    function setStatus(message, isError = false) {
        const element = document.querySelector('[data-dashboard-status]');

        if (!element) {
            return;
        }

        element.textContent = message;
        element.classList.toggle('text-danger', isError);
        element.classList.toggle('text-body-secondary', !isError);
    }

    function setMetric(key, value) {
        document.querySelectorAll('[data-dashboard-metric]').forEach(function (element) {
            if (element.getAttribute('data-dashboard-metric') === key) {
                element.textContent = String(Math.max(0, Number(value) || 0));
            }
        });
    }

    function setApprovalMetric(key, value) {
        document.querySelectorAll('[data-dashboard-approval]').forEach(function (element) {
            if (element.getAttribute('data-dashboard-approval') === key) {
                element.textContent = String(Math.max(0, Number(value) || 0));
            }
        });
    }

    function setUserMetric(key, value) {
        document.querySelectorAll('[data-dashboard-user-metric]').forEach(function (element) {
            if (element.getAttribute('data-dashboard-user-metric') === key) {
                element.textContent = String(Math.max(0, Number(value) || 0));
            }
        });
    }

    function formatDate(value) {
        if (!value) {
            return '—';
        }

        const date = new Date(String(value) + 'T00:00:00');

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return new Intl.DateTimeFormat(undefined, {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        }).format(date);
    }

    function formatTime(value) {
        if (!value) {
            return '';
        }

        const match = String(value).match(/^(\d{2}:\d{2})/);

        return match ? match[1] : String(value);
    }

    function makeCell(value) {
        const cell = document.createElement('td');

        cell.textContent = value === null || value === undefined || value === ''
            ? '—'
            : String(value);

        return cell;
    }

    function makeStatusCell(status) {
        const cell = document.createElement('td');
        const badge = document.createElement('span');
        const normalizedStatus = String(status || 'unknown').toLowerCase();

        badge.className = 'badge ' + (
            STATUS_CLASSES[normalizedStatus] || 'text-bg-secondary'
        );
        badge.textContent = normalizedStatus.charAt(0).toUpperCase()
            + normalizedStatus.slice(1);

        cell.appendChild(badge);

        return cell;
    }

    function renderBookingTable(name, bookings) {
        const container = document.querySelector(
            '[data-dashboard-table="' + name + '"]'
        );

        if (!container) {
            return;
        }

        container.replaceChildren();

        if (!Array.isArray(bookings) || bookings.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-body-secondary py-4';
            empty.setAttribute('data-dashboard-empty', '');
            empty.textContent = 'No bookings to display.';
            container.appendChild(empty);

            return;
        }

        const responsive = document.createElement('div');
        responsive.className = 'table-responsive';

        const table = document.createElement('table');
        table.className = 'table table-hover align-middle mb-0';

        const thead = document.createElement('thead');
        const headingRow = document.createElement('tr');

        ['Resource', 'Date', 'Time', 'Status', 'Purpose'].forEach(function (label) {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = label;
            headingRow.appendChild(th);
        });

        thead.appendChild(headingRow);

        const tbody = document.createElement('tbody');
        tbody.setAttribute('data-dashboard-rows', '');

        bookings.forEach(function (booking) {
            if (!booking || typeof booking !== 'object') {
                return;
            }

            const row = document.createElement('tr');

            if (booking.booking_id !== undefined && booking.booking_id !== null) {
                row.setAttribute('data-booking-id', String(booking.booking_id));
            }

            row.appendChild(makeCell(booking.resource_name || 'Unknown resource'));
            row.appendChild(makeCell(formatDate(booking.slot_date)));

            const start = formatTime(booking.start_time);
            const end = formatTime(booking.end_time);

            row.appendChild(makeCell(
                start && end ? start + ' – ' + end : start || end || '—'
            ));
            row.appendChild(makeStatusCell(booking.status));
            row.appendChild(makeCell(booking.purpose));

            tbody.appendChild(row);
        });

        table.appendChild(thead);
        table.appendChild(tbody);
        responsive.appendChild(table);
        container.appendChild(responsive);
    }

    function renderApprovalTable(name, items, showDecision, emptyMessage) {
        const container = document.querySelector(
            '[data-dashboard-approval-table="' + name + '"]'
        );

        if (!container) {
            return;
        }

        container.replaceChildren();

        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-body-secondary py-4';
            empty.setAttribute('data-dashboard-empty', '');
            empty.textContent = emptyMessage || (
                showDecision
                    ? 'No recent approval decisions.'
                    : 'No pending bookings require your approval.'
            );

            container.appendChild(empty);

            return;
        }

        const headers = [
            'Requester',
            'Resource',
            'Date',
            'Time',
            'Status',
            'Purpose'
        ];

        if (showDecision) {
            headers.push('Decision date', 'Comment');
        }

        const responsive = document.createElement('div');
        responsive.className = 'table-responsive';

        const table = document.createElement('table');
        table.className = 'table table-hover align-middle mb-0';

        const thead = document.createElement('thead');
        const headingRow = document.createElement('tr');

        headers.forEach(function (label) {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = label;
            headingRow.appendChild(th);
        });

        thead.appendChild(headingRow);

        const tbody = document.createElement('tbody');
        tbody.setAttribute('data-dashboard-approval-rows', '');

        items.forEach(function (item) {
            if (!item || typeof item !== 'object') {
                return;
            }

            const row = document.createElement('tr');

            if (item.approval_id !== undefined && item.approval_id !== null) {
                row.setAttribute('data-approval-id', String(item.approval_id));
            }

            row.appendChild(makeCell(item.requester_name || 'Unknown user'));
            row.appendChild(makeCell(item.resource_name || 'Unknown resource'));
            row.appendChild(makeCell(formatDate(item.slot_date)));

            const start = formatTime(item.start_time);
            const end = formatTime(item.end_time);

            row.appendChild(makeCell(
                start && end ? start + ' – ' + end : start || end || '—'
            ));
            row.appendChild(makeStatusCell(item.approval_status));
            row.appendChild(makeCell(item.purpose));

            if (showDecision) {
                const decisionDate = item.decided_at
                    || item.approval_updated_at
                    || '';

                row.appendChild(makeCell(
                    decisionDate
                        ? formatDate(String(decisionDate).slice(0, 10))
                        : '—'
                ));
                row.appendChild(makeCell(item.approval_comment));
            }

            tbody.appendChild(row);
        });

        table.appendChild(thead);
        table.appendChild(tbody);
        responsive.appendChild(table);
        container.appendChild(responsive);
    }

    function updateDashboard(data) {
        const metrics = data.metrics && typeof data.metrics === 'object'
            ? data.metrics
            : {};

        const bookings = metrics.bookings_by_status
            && typeof metrics.bookings_by_status === 'object'
            ? metrics.bookings_by_status
            : {};

        const approvals = metrics.approvals_by_status
            && typeof metrics.approvals_by_status === 'object'
            ? metrics.approvals_by_status
            : {};

        const resources = metrics.resources
            && typeof metrics.resources === 'object'
            ? metrics.resources
            : {};

        const users = metrics.users && typeof metrics.users === 'object'
            ? metrics.users
            : {};

        const totalBookings = Object.values(bookings).reduce(function (sum, value) {
            return sum + Math.max(0, Number(value) || 0);
        }, 0);

        setMetric('total', totalBookings);
        setMetric('pending', bookings.pending);
        setMetric('approved', bookings.approved);
        setMetric('rejected', bookings.rejected);
        setMetric('cancelled', bookings.cancelled);
        setMetric('completed', bookings.completed);
        setMetric('pending_approvals', metrics.pending_approvals);
        setMetric('unread_notifications', metrics.unread_notifications);

        document.querySelectorAll('[data-dashboard-unread-badge]').forEach(function (element) {
            element.classList.toggle(
                'd-none',
                Number(metrics.unread_notifications) <= 0
            );
        });

        setMetric('total_resources', resources.total);
        setMetric('active_resources', resources.active);
        setMetric('inactive_resources', resources.inactive);

        setUserMetric('total', users.total);
        setUserMetric('regular_users', users.regular_users);
        setUserMetric('supervisors', users.supervisors);
        setUserMetric('administrators', users.administrators);

        setApprovalMetric('pending', approvals.pending);
        setApprovalMetric('approved', approvals.approved);
        setApprovalMetric('rejected', approvals.rejected);

        renderBookingTable('upcoming', data.upcoming_bookings);
        renderBookingTable('recent', data.recent_bookings);

        renderApprovalTable(
            'admin-pending',
            data.pending_approval_items,
            false,
            'No pending bookings require approval.'
        );

        renderApprovalTable(
            'pending',
            data.pending_approval_items,
            false
        );

        renderApprovalTable(
            'recent-decisions',
            data.recent_approval_decisions,
            true
        );
    }

    function getErrorMessage(response) {
        const helper = window.App
            && window.App.Core
            && window.App.Core.Response;

        return helper && typeof helper.getErrorMessage === 'function'
            ? helper.getErrorMessage(response)
            : 'Unable to refresh the dashboard.';
    }

    function refreshDashboard(button) {
        if (isRefreshing) {
            return;
        }

        const ajax = window.App && window.App.Core && window.App.Core.Ajax;
        const responseHelper = window.App
            && window.App.Core
            && window.App.Core.Response;

        if (!ajax || typeof ajax.get !== 'function' || !responseHelper) {
            setStatus(
                'Dashboard AJAX helpers are unavailable. Reload the page and try again.',
                true
            );
            return;
        }

        isRefreshing = true;

        const originalLabel = button.textContent;
        button.disabled = true;
        button.textContent = 'Refreshing…';
        setStatus('Refreshing dashboard…');

        const request = ajax.get(getBaseUrl() + API_PATH, {}, {
            cache: false
        });

        request.done(function (payload, textStatus, xhr) {
            const normalized = responseHelper.normalize(
                payload,
                xhr && xhr.status ? xhr.status : 200
            );

            if (!normalized.success) {
                setStatus(getErrorMessage(normalized), true);
                return;
            }

            if (!normalized.data || typeof normalized.data !== 'object') {
                setStatus('The dashboard response has an invalid format.', true);
                return;
            }

            updateDashboard(normalized.data);
            setStatus('Dashboard updated.');
        });

        request.fail(function (xhr, textStatus, errorThrown) {
            let normalized;

            if (xhr && xhr.responseJSON) {
                normalized = responseHelper.normalize(
                    xhr.responseJSON,
                    xhr.status || 0
                );
            } else {
                normalized = responseHelper.normalizeNetworkError(
                    xhr,
                    textStatus,
                    errorThrown
                );
            }

            setStatus(getErrorMessage(normalized), true);
        });

        request.always(function () {
            button.disabled = false;
            button.textContent = originalLabel || 'Refresh dashboard';
            isRefreshing = false;
        });
    }

    function init() {
        const button = document.querySelector('[data-dashboard-refresh]');

        if (!button) {
            return;
        }

        button.addEventListener('click', function () {
            refreshDashboard(button);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})(window, window.jQuery);