
'use strict';

/**
 * Handles loading pending approvals and submitting approval decisions.
 */
(function (window, document) {
    const page = document.getElementById('approvals-page');

    if (!page || !window.App || !window.App.Core || !window.App.Core.Ajax) {
        return;
    }

    const apiUrl = (page.dataset.apiUrl || '').replace(/\/+$/, '');
    const alertBox = document.getElementById('approvals-alert');
    const loadingIndicator = document.getElementById('approvals-loading');
    const emptyState = document.getElementById('approvals-empty');
    const table = document.getElementById('approvals-table');
    const tableBody = document.getElementById('approvals-table-body');
    const refreshButton = document.getElementById('approvals-refresh');

    let loadingQueue = false;
    let activeDecisionBookingId = null;

    /**
     * Escape a value before inserting it into HTML.
     *
     * @param {*} value
     * @returns {string}
     */
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            const replacements = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };

            return replacements[character];
        });
    }

    /**
     * Display a page-level alert.
     *
     * @param {string} message
     * @param {'success'|'danger'|'warning'|'info'} type
     * @returns {void}
     */
    function showAlert(message, type) {
        if (!alertBox) {
            window.alert(message);
            return;
        }

        alertBox.className = 'alert alert-' + type;
        alertBox.textContent = message;
        alertBox.hidden = false;
    }

    /**
     * Clear the page-level alert.
     *
     * @returns {void}
     */
    function clearAlert() {
        if (!alertBox) {
            return;
        }

        alertBox.textContent = '';
        alertBox.hidden = true;
    }

    /**
     * Toggle loading indicators and decision controls.
     *
     * @param {boolean} isLoading
     * @returns {void}
     */
    function setLoading(isLoading) {
        if (loadingIndicator) {
            loadingIndicator.hidden = !isLoading;
        }

        page.querySelectorAll('[data-approval-action]').forEach(function (button) {
            button.disabled = isLoading || activeDecisionBookingId !== null;
        });
    }

    /**
     * Format a value for display.
     *
     * @param {*} value
     * @returns {string}
     */
    function formatValue(value) {
        if (value === null || value === undefined || value === '') {
            return '—';
        }

        return String(value);
    }

    /**
     * Render the pending approval queue.
     *
     * @param {Array<object>} items
     * @returns {void}
     */
    function renderQueue(items) {
        if (!tableBody) {
            return;
        }

        if (!Array.isArray(items) || items.length === 0) {
            tableBody.replaceChildren();

            if (emptyState) {
                emptyState.hidden = false;
            }

            if (table) {
                table.hidden = true;
            }

            return;
        }

        if (emptyState) {
            emptyState.hidden = true;
        }

        if (table) {
            table.hidden = false;
        }

        tableBody.innerHTML = items.map(function (item) {
            const bookingId = Number(item.booking_id);

            if (!Number.isSafeInteger(bookingId) || bookingId <= 0) {
                return '';
            }

            const requester = escapeHtml(
                item.requester_name || item.full_name || item.username || 'Unknown'
            );
            const resource = escapeHtml(
                item.resource_name || item.resource || '—'
            );
            const resourceType = escapeHtml(item.resource_type_name || '');
            const location = escapeHtml(item.location_name || '');
            const purpose = escapeHtml(item.purpose || '');
            const date = escapeHtml(
                formatValue(item.slot_date || item.booking_date)
            );
            const startTime = escapeHtml(formatValue(item.start_time));
            const endTime = escapeHtml(formatValue(item.end_time));
            const schedule = date + ' ' + startTime + '–' + endTime;
            const resourceDetails = [resourceType, location]
                .filter(Boolean)
                .join(' · ');

            return `
                <tr data-booking-id="${bookingId}">
                    <td>${bookingId}</td>
                    <td>${requester}</td>
                    <td>
                        <div>${resource}</div>
                        ${
                            resourceDetails
                                ? '<small class="text-muted">' +
                                  resourceDetails +
                                  '</small>'
                                : ''
                        }
                    </td>
                    <td>${schedule}</td>
                    <td>${purpose}</td>
                    <td class="text-nowrap">
                        <button
                            type="button"
                            class="btn btn-sm btn-success me-1"
                            data-approval-action="approve"
                            data-booking-id="${bookingId}"
                        >Approve</button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-approval-action="reject"
                            data-booking-id="${bookingId}"
                        >Reject</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    /**
     * Load pending approvals from the API.
     *
     * @returns {void}
     */
    function loadQueue() {
        if (loadingQueue || activeDecisionBookingId !== null || !apiUrl) {
            return;
        }

        loadingQueue = true;
        clearAlert();
        setLoading(true);

        window.App.Core.Ajax.get(apiUrl)
            .done(function (response) {
                if (!response || response.success !== true) {
                    showAlert(
                        response && response.error && response.error.message
                            ? response.error.message
                            : 'Unable to load pending approvals.',
                        'danger'
                    );
                    return;
                }

                const data = response.data || {};
                renderQueue(Array.isArray(data.items) ? data.items : []);
            })
            .fail(function (xhr) {
                const response = xhr.responseJSON || {};
                const message =
                    (response.error && response.error.message) ||
                    response.message ||
                    'Unable to load pending approvals. Please try again.';

                showAlert(message, 'danger');
            })
            .always(function () {
                loadingQueue = false;
                setLoading(false);
            });
    }

    /**
     * Submit an approval or rejection decision.
     *
     * @param {number} bookingId
     * @param {'approve'|'reject'} action
     * @returns {void}
     */
    function submitDecision(bookingId, action) {
        if (
            !Number.isSafeInteger(bookingId) ||
            bookingId <= 0 ||
            (action !== 'approve' && action !== 'reject') ||
            activeDecisionBookingId !== null ||
            loadingQueue ||
            !apiUrl
        ) {
            return;
        }

        let comment = null;

        if (action === 'approve') {
            if (!window.confirm('Approve this booking?')) {
                return;
            }
        } else {
            comment = window.prompt('Enter the reason for rejection:');

            if (comment === null) {
                return;
            }

            comment = comment.trim();

            if (comment === '') {
                showAlert('A rejection reason is required.', 'warning');
                return;
            }
        }

        activeDecisionBookingId = bookingId;
        setLoading(true);
        clearAlert();

        const payload = action === 'reject' ? { comment: comment } : {};
        let decisionSucceeded = false;
        let successMessage = '';

        window.App.Core.Ajax.post(
            apiUrl + '/' + bookingId + '/' + action,
            payload
        )
            .done(function (response) {
                if (!response || response.success !== true) {
                    const message =
                        (response &&
                            response.error &&
                            response.error.message) ||
                        (response && response.message) ||
                        'Unable to submit the decision.';

                    showAlert(message, 'danger');
                    return;
                }

                decisionSucceeded = true;
                successMessage =
                    response.message ||
                    (response.data && response.data.message) ||
                    (action === 'approve'
                        ? 'Booking approved successfully.'
                        : 'Booking rejected successfully.');
            })
            .fail(function (xhr) {
                const response = xhr.responseJSON || {};
                const message =
                    (response.error && response.error.message) ||
                    response.message ||
                    'Unable to submit the decision. Please try again.';

                showAlert(message, 'danger');
            })
            .always(function () {
                activeDecisionBookingId = null;
                setLoading(false);

                if (decisionSucceeded) {
                    loadQueue();
                    showAlert(successMessage, 'success');
                }
            });
    }

    page.addEventListener('click', function (event) {
        const target = event.target;

        if (!target || typeof target.closest !== 'function') {
            return;
        }

        const button = target.closest('[data-approval-action]');

        if (!button || !page.contains(button) || button.disabled) {
            return;
        }

        submitDecision(
            Number(button.dataset.bookingId),
            button.dataset.approvalAction
        );
    });

    if (refreshButton) {
        refreshButton.addEventListener('click', loadQueue);
    }

    loadQueue();
})(window, document);