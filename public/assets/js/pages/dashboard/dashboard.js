(function () {
    'use strict';

    const API_PATH = '/api/dashboard';
    const REFRESH_LABEL = 'Refresh dashboard';

    let isRefreshing = false;

    /**
     * Resolve the application base URL.
     *
     * @returns {string} Base URL without a trailing slash.
     */
    function getBaseUrl() {
        const meta = document.querySelector('meta[name="app-base-url"]');

        if (meta && meta.content) {
            return meta.content.replace(/\/+$/, '');
        }

        const path = window.location.pathname;
        const marker = '/public/';

        const markerIndex = path.indexOf(marker);

        if (markerIndex !== -1) {
            return path.slice(0, markerIndex + marker.length - 1);
        }

        return '';
    }

    /**
     * Create or find the dashboard refresh status element.
     *
     * @returns {HTMLElement|null} Status element.
     */
    function getStatusElement() {
        const existing = document.querySelector('[data-dashboard-status]');

        if (existing) {
            return existing;
        }

        const heading = document.querySelector('h1');

        if (!heading) {
            return null;
        }

        const status = document.createElement('p');
        status.className = 'small text-body-secondary mt-2 mb-0';
        status.setAttribute('data-dashboard-status', '');
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');

        heading.insertAdjacentElement('afterend', status);

        return status;
    }

    /**
     * Display a dashboard status message.
     *
     * @param {string} message Message to display.
     * @param {boolean} isError Whether the message represents an error.
     * @returns {void}
     */
    function setStatus(message, isError) {
        const status = getStatusElement();

        if (!status) {
            return;
        }

        status.textContent = message;
        status.classList.toggle('text-danger', Boolean(isError));
        status.classList.toggle('text-body-secondary', !isError);
    }

    /**
     * Read and validate the dashboard API response.
     *
     * @param {Response} response Fetch response.
     * @returns {Promise<object>} Valid API payload.
     */
    async function readPayload(response) {
        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error(
                response.redirected
                    ? 'Your session may have expired. Please sign in again.'
                    : 'The server returned an unexpected response.'
            );
        }

        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('The server returned invalid JSON.');
        }

        if (!response.ok || payload.success !== true) {
            const message = payload.error && payload.error.message;

            throw new Error(
                typeof message === 'string'
                    ? message
                    : 'Unable to refresh the dashboard.'
            );
        }

        if (!payload.data || typeof payload.data !== 'object') {
            throw new Error('The dashboard response has an invalid format.');
        }

        return payload.data;
    }

    /**
     * Refresh dashboard data and reload the server-rendered view.
     *
     * @param {HTMLButtonElement} button Refresh button.
     * @returns {Promise<void>}
     */
    async function refreshDashboard(button) {
        if (isRefreshing) {
            return;
        }

        isRefreshing = true;

        const originalLabel = button.textContent;

        button.disabled = true;
        button.textContent = 'Refreshing…';
        setStatus('Refreshing dashboard data…', false);

        try {
            const response = await fetch(
                getBaseUrl() + API_PATH,
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    cache: 'no-store'
                }
            );

            await readPayload(response);

            window.location.reload();
        } catch (error) {
            setStatus(
                error instanceof Error
                    ? error.message
                    : 'Unable to refresh the dashboard.',
                true
            );

            button.disabled = false;
            button.textContent = originalLabel || REFRESH_LABEL;
            isRefreshing = false;
        }
    }

    /**
     * Initialize dashboard refresh behavior.
     *
     * @returns {void}
     */
    function init() {
        const container = document.querySelector('.container-fluid');

        if (!container || document.querySelector('[data-dashboard-refresh]')) {
            return;
        }

        const header = container.querySelector('h1');

        if (!header) {
            return;
        }

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'btn btn-outline-primary';
        button.textContent = REFRESH_LABEL;
        button.setAttribute('data-dashboard-refresh', '');
        button.addEventListener('click', function () {
            refreshDashboard(button);
        });

        const headerGroup = header.closest('.d-flex');

        if (headerGroup) {
            const actions = headerGroup.querySelector('.d-flex.gap-2');

            if (actions) {
                actions.prepend(button);
            } else {
                headerGroup.appendChild(button);
            }
        } else {
            header.insertAdjacentElement('afterend', button);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();