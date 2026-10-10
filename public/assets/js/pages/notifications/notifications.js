(function () {
    'use strict';

    const PAGE_SIZE = 10;
    const DROPDOWN_PAGE_SIZE = 5;

    const state = {
        page: 1,
        totalPages: 1,
        loadingList: false,
        loadingCount: false,
        loadingDropdown: false,
        markingIds: new Set(),
        markingAll: false,
        unreadCount: 0,
        listRequestId: 0,
        countRequestId: 0,
        dropdownRequestId: 0,
        sessionExpired: false,
    };

    const selectors = {
        page: '[data-notifications-page]',
        list: '[data-notifications-list]',
        pageLoading: '[data-notifications-loading]',
        pageEmpty: '[data-notifications-empty]',
        pageError: '[data-notifications-error]',
        pagination: '[data-notifications-pagination]',
        paginationInfo: '[data-notifications-pagination-info]',
        refresh: '[data-notifications-refresh]',
        markAll: '[data-notifications-mark-all]',
        pageUnreadCount: '[data-notifications-unread-count]',
        dropdownToggle: '#notificationDropdownToggle',
        dropdownContent: '#notificationDropdownContent',
        unreadBadge: '#notificationUnreadBadge',
    };

    /**
     * Read the application's base URL.
     *
     * @returns {string} Base URL without a trailing slash.
     */
    function getBaseUrl() {
        const page = document.querySelector(selectors.page);
        const meta = document.querySelector('meta[name="app-base-url"]');

        const value = (page && page.dataset.apiUrl)
            ? page.dataset.apiUrl
            : (meta ? meta.content : '');

        return String(value || '').replace(/\/+$/, '');
    }

    /**
     * Read the current CSRF token.
     *
     * @returns {string} CSRF token, or an empty string if unavailable.
     */
    function getCsrfToken() {
        const meta = document.querySelector(
            'meta[name="csrf-token"], meta[name="csrf_token"]'
        );

        if (meta && meta.content) {
            return meta.content;
        }

        const input = document.querySelector(
            'input[name="_token"], input[name="csrf_token"]'
        );

        return input ? input.value : '';
    }

    /**
     * Build an API URL using the configured base URL.
     *
     * @param {string} path API path beginning with a slash.
     * @returns {string} Absolute or root-relative API URL.
     */
    function apiUrl(path) {
        return getBaseUrl() + path;
    }

    /**
     * Convert an API response into a predictable result.
     *
     * @param {Response} response Fetch response.
     * @returns {Promise<{response: Response, payload: object|null}>}
     */
    async function readResponse(response) {
        const contentType = response.headers.get('content-type') || '';
        let payload = null;

        if (contentType.includes('application/json')) {
            try {
                payload = await response.json();
            } catch (error) {
                throw createApiError(
                    'The server returned an invalid JSON response.',
                    response.status
                );
            }
        } else if (response.status !== 204) {
            const text = await response.text();

            if (text.trim() !== '') {
                throw createApiError(
                    response.redirected
                        ? 'Your session may have expired. Please sign in again.'
                        : 'The server returned an unexpected response.',
                    response.status
                );
            }
        }

        if (response.status === 401 || response.status === 419) {
            throw createApiError(
                'Your session has expired. Please sign in again.',
                response.status,
                true
            );
        }

        if (!response.ok) {
            const message = payload
                && payload.error
                && typeof payload.error.message === 'string'
                ? payload.error.message
                : (
                    payload && typeof payload.message === 'string'
                        ? payload.message
                        : 'The request failed. Please try again.'
                );

            throw createApiError(message, response.status);
        }

        if (payload && payload.success === false) {
            const error = payload.error || {};
            const code = String(error.code || '').toUpperCase();
            const expired = [
                'UNAUTHENTICATED',
                'SESSION_EXPIRED',
                'AUTHENTICATION_REQUIRED',
                'CSRF_TOKEN_MISMATCH',
            ].includes(code);

            throw createApiError(
                error.message || 'The request could not be completed.',
                response.status,
                expired
            );
        }

        return { response: response, payload: payload };
    }

    /**
     * Create a consistent API error.
     *
     * @param {string} message Human-readable error message.
     * @param {number} status HTTP status code.
     * @param {boolean} sessionExpired Whether the session is no longer valid.
     * @returns {Error} API error with status metadata.
     */
    function createApiError(message, status, sessionExpired) {
        const error = new Error(message);
        error.status = Number(status || 0);
        error.sessionExpired = Boolean(sessionExpired);
        return error;
    }

    /**
     * Send an authenticated same-origin API request.
     *
     * @param {string} path API path.
     * @param {object} options Fetch options.
     * @returns {Promise<object|null>} Response data.
     */
    async function request(path, options) {
        const settings = Object.assign(
            {
                method: 'GET',
                headers: {},
                credentials: 'same-origin',
                cache: 'no-store',
            },
            options || {}
        );

        settings.headers = Object.assign(
            {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            settings.headers || {}
        );

        if (!['GET', 'HEAD', 'OPTIONS'].includes(
            String(settings.method).toUpperCase()
        )) {
            const token = getCsrfToken();

            if (token) {
                settings.headers['X-CSRF-Token'] = token;
            }
        }

        let response;

        try {
            response = await fetch(apiUrl(path), settings);
        } catch (error) {
            throw createApiError(
                'Unable to connect to the server. Check your connection and try again.',
                0
            );
        }

        const result = await readResponse(response);

        if (result.payload === null) {
            return null;
        }

        return result.payload.data !== undefined
            ? result.payload.data
            : result.payload;
    }

    /**
     * Display a message in an error container.
     *
     * @param {HTMLElement|null} container Error container.
     * @param {string} message Message to display.
     * @param {boolean} sessionExpired Whether to show a sign-in link.
     */
    function showError(container, message, sessionExpired) {
        if (!container) {
            return;
        }

        container.replaceChildren();
        container.hidden = false;
        container.classList.remove('d-none');
        container.setAttribute('role', 'alert');

        const text = document.createElement('span');
        text.textContent = message;
        container.appendChild(text);

        if (sessionExpired) {
            const login = document.createElement('a');
            login.href = apiUrl('/login');
            login.className = 'ms-2';
            login.textContent = 'Sign in';
            container.appendChild(login);
        }
    }

    /**
     * Clear an error container.
     *
     * @param {HTMLElement|null} container Error container.
     */
    function clearError(container) {
        if (!container) {
            return;
        }

        container.replaceChildren();
        container.hidden = true;
        container.classList.add('d-none');
    }

    /**
     * Set an element's visible state.
     *
     * @param {HTMLElement|null} element Target element.
     * @param {boolean} visible Whether the element should be visible.
     */
    function setVisible(element, visible) {
        if (!element) {
            return;
        }

        element.hidden = !visible;
        element.classList.toggle('d-none', !visible);
    }

    /**
     * Extract notification items from supported API response shapes.
     *
     * @param {object|null} data API response data.
     * @returns {Array<object>} Notification items.
     */
    function getItems(data) {
        if (Array.isArray(data)) {
            return data;
        }

        if (!data || typeof data !== 'object') {
            return [];
        }

        if (Array.isArray(data.items)) {
            return data.items;
        }

        if (Array.isArray(data.notifications)) {
            return data.notifications;
        }

        return [];
    }

    /**
     * Extract pagination metadata.
     *
     * @param {object|null} data API response data.
     * @param {number} fallbackPage Current page.
     * @returns {{page: number, totalPages: number, total: number}}
     */
    function getPagination(data, fallbackPage) {
        const pagination = data && data.pagination
            ? data.pagination
            : {};

        const page = Number(
            pagination.current_page
            || pagination.page
            || (data && data.current_page)
            || fallbackPage
        );

        const totalPages = Number(
            pagination.last_page
            || pagination.total_pages
            || pagination.totalPages
            || (data && data.total_pages)
            || 1
        );

        const total = Number(
            pagination.total
            || (data && data.total)
            || 0
        );

        return {
            page: Math.max(1, page || 1),
            totalPages: Math.max(1, totalPages || 1),
            total: Math.max(0, total || 0),
        };
    }

    /**
     * Extract the unread count from supported API response shapes.
     *
     * @param {object|null} data API response data.
     * @returns {number} Non-negative unread count.
     */
    function getUnreadCount(data) {
        if (typeof data === 'number' || typeof data === 'string') {
            return Math.max(0, Number(data) || 0);
        }

        if (!data || typeof data !== 'object') {
            return 0;
        }

        return Math.max(
            0,
            Number(
                data.unread_count
                ?? data.unreadCount
                ?? data.count
                ?? 0
            ) || 0
        );
    }

    /**
     * Determine whether a notification is read.
     *
     * @param {object} notification Notification record.
     * @returns {boolean} True if the notification is read.
     */
    function isRead(notification) {
        if (notification.read_at || notification.readAt) {
            return true;
        }

        const value = notification.is_read ?? notification.isRead ?? notification.read;

        return value === true
            || value === 1
            || value === '1'
            || value === 'true';
    }

    /**
     * Safely format a notification date.
     *
     * @param {string} value Date string from the API.
     * @returns {string} Formatted date or original value.
     */
    function formatDate(value) {
        if (!value) {
            return '';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    }

    /**
     * Create a notification list item without injecting HTML.
     *
     * @param {object} notification Notification record.
     * @param {boolean} showReadAction Whether to show the mark-as-read action.
     * @returns {HTMLElement} Notification element.
     */
    function createNotificationElement(notification, showReadAction) {
        const item = document.createElement('article');
        const read = isRead(notification);
        const id = notification.id;

        item.className = 'notification-item';
        item.dataset.notificationId = id === undefined || id === null
            ? ''
            : String(id);

        if (!read) {
            item.classList.add('notification-item--unread');
        }

        const content = document.createElement('div');
        content.className = 'notification-item__content';

        const title = document.createElement('h3');
        title.className = 'notification-item__title';
        title.textContent = String(
            notification.title
            || notification.subject
            || 'Notification'
        );

        const message = document.createElement('p');
        message.className = 'notification-item__message';
        message.textContent = String(
            notification.message
            || notification.content
            || notification.body
            || ''
        );

        content.appendChild(title);

        if (message.textContent !== '') {
            content.appendChild(message);
        }

        const createdAt = notification.created_at
            || notification.createdAt
            || notification.created_on;

        if (createdAt) {
            const date = document.createElement('time');
            date.className = 'notification-item__date';
            date.dateTime = String(createdAt);
            date.textContent = formatDate(createdAt);
            content.appendChild(date);
        }

        item.appendChild(content);

        if (showReadAction && !read && id !== undefined && id !== null) {
            const action = document.createElement('button');
            action.type = 'button';
            action.className = 'btn btn-sm btn-outline-secondary notification-item__action';
            action.dataset.notificationRead = String(id);
            action.textContent = 'Mark as read';

            if (state.markingIds.has(String(id))) {
                action.disabled = true;
                action.textContent = 'Saving…';
            }

            item.appendChild(action);
        }

        return item;
    }

    /**
     * Update unread count badges and page summary.
     *
     * @param {number} count Unread notification count.
     */
    function updateUnreadCount(count) {
        state.unreadCount = Math.max(0, Number(count) || 0);

        const badge = document.querySelector(selectors.unreadBadge);
        const pageCount = document.querySelector(selectors.pageUnreadCount);

        if (badge) {
            badge.textContent = state.unreadCount > 99
                ? '99+'
                : String(state.unreadCount);

            setVisible(badge, state.unreadCount > 0);
            badge.setAttribute('aria-label', state.unreadCount + ' unread notifications');
        }

        if (pageCount) {
            pageCount.textContent = String(state.unreadCount);
        }

        document.querySelectorAll(selectors.markAll).forEach(function (button) {
            button.disabled = state.unreadCount === 0 || state.markingAll;
        });
    }

    /**
     * Update pagination controls for the notification page.
     *
     * @param {{page: number, totalPages: number, total: number}} pagination Metadata.
     */
    function renderPagination(pagination) {
        const container = document.querySelector(selectors.pagination);
        const info = document.querySelector(selectors.paginationInfo);

        state.page = pagination.page;
        state.totalPages = pagination.totalPages;

        if (info) {
            info.textContent = pagination.total > 0
                ? 'Page ' + pagination.page + ' of ' + pagination.totalPages
                    + ' · ' + pagination.total + ' notifications'
                : 'No notifications';
        }

        if (!container) {
            return;
        }

        container.replaceChildren();

        if (pagination.totalPages <= 1) {
            setVisible(container, false);
            return;
        }

        setVisible(container, true);

        const previous = document.createElement('button');
        previous.type = 'button';
        previous.className = 'btn btn-sm btn-outline-secondary';
        previous.dataset.notificationsPage = String(pagination.page - 1);
        previous.textContent = 'Previous';
        previous.disabled = pagination.page <= 1;

        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'btn btn-sm btn-outline-secondary';
        next.dataset.notificationsPage = String(pagination.page + 1);
        next.textContent = 'Next';
        next.disabled = pagination.page >= pagination.totalPages;

        container.append(previous, next);
    }

    /**
     * Render notification items in a container.
     *
     * @param {HTMLElement|null} container List container.
     * @param {Array<object>} items Notifications to render.
     * @param {boolean} showReadAction Whether mark-as-read actions are shown.
     */
    function renderItems(container, items, showReadAction) {
        if (!container) {
            return;
        }

        container.replaceChildren();

        items.forEach(function (notification) {
            container.appendChild(
                createNotificationElement(notification, showReadAction)
            );
        });
    }

    /**
     * Load the notification list for the current page.
     *
     * @param {number} page Page number to load.
     * @returns {Promise<void>}
     */
    async function loadPage(page) {
        const container = document.querySelector(selectors.list);

        if (!container || state.loadingList) {
            return;
        }

        const requestId = ++state.listRequestId;
        const requestedPage = Math.max(1, Number(page) || 1);
        const loading = document.querySelector(selectors.pageLoading);
        const empty = document.querySelector(selectors.pageEmpty);
        const errorBox = document.querySelector(selectors.pageError);

        state.loadingList = true;
        clearError(errorBox);
        setVisible(loading, true);
        setVisible(empty, false);

        const refresh = document.querySelector(selectors.refresh);

        if (refresh) {
            refresh.disabled = true;
        }

        try {
            const data = await request(
                '/api/notifications?page=' + requestedPage
                    + '&per_page=' + PAGE_SIZE,
                { method: 'GET' }
            );

            if (requestId !== state.listRequestId) {
                return;
            }

            const items = getItems(data);
            const pagination = getPagination(data, requestedPage);

            renderItems(container, items, true);
            renderPagination(pagination);
            setVisible(empty, items.length === 0);

            if (items.length === 0) {
                container.replaceChildren();
            }

            state.sessionExpired = false;
        } catch (error) {
            if (requestId !== state.listRequestId) {
                return;
            }

            showError(errorBox, error.message, error.sessionExpired);
            state.sessionExpired = Boolean(error.sessionExpired);

            if (error.sessionExpired) {
                renderItems(container, [], true);
                setVisible(empty, false);
                renderPagination({ page: 1, totalPages: 1, total: 0 });
            }
        } finally {
            if (requestId === state.listRequestId) {
                state.loadingList = false;
                setVisible(loading, false);

                if (refresh) {
                    refresh.disabled = false;
                }
            }
        }
    }

    /**
     * Load and update the unread notification count.
     *
     * @returns {Promise<void>}
     */
    async function loadUnreadCount() {
        const requestId = ++state.countRequestId;

        if (state.loadingCount) {
            return;
        }

        state.loadingCount = true;

        try {
            const data = await request(
                '/api/notifications/unread-count',
                { method: 'GET' }
            );

            if (requestId !== state.countRequestId) {
                return;
            }

            updateUnreadCount(getUnreadCount(data));
        } catch (error) {
            if (error.sessionExpired) {
                state.sessionExpired = true;
                showError(
                    document.querySelector(selectors.pageError),
                    error.message,
                    true
                );
            }
        } finally {
            if (requestId === state.countRequestId) {
                state.loadingCount = false;
            }
        }
    }

    /**
     * Load notifications in the navbar dropdown.
     *
     * @returns {Promise<void>}
     */
    async function loadDropdown() {
        const container = document.querySelector(selectors.dropdownContent);

        if (!container || state.loadingDropdown) {
            return;
        }

        const requestId = ++state.dropdownRequestId;
        state.loadingDropdown = true;

        container.replaceChildren();

        const loading = document.createElement('p');
        loading.className = 'notification-dropdown__status';
        loading.textContent = 'Loading notifications…';
        container.appendChild(loading);

        try {
            const data = await request(
                '/api/notifications?page=1&per_page=' + DROPDOWN_PAGE_SIZE,
                { method: 'GET' }
            );

            if (requestId !== state.dropdownRequestId) {
                return;
            }

            const items = getItems(data);
            container.replaceChildren();

            if (items.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'notification-dropdown__status';
                empty.textContent = 'You have no notifications.';
                container.appendChild(empty);
                return;
            }

            items.forEach(function (notification) {
                container.appendChild(
                    createNotificationElement(notification, true)
                );
            });
        } catch (error) {
            if (requestId !== state.dropdownRequestId) {
                return;
            }

            container.replaceChildren();

            const message = document.createElement('p');
            message.className = 'notification-dropdown__status';
            message.textContent = error.message;
            container.appendChild(message);

            if (error.sessionExpired) {
                const login = document.createElement('a');
                login.href = apiUrl('/login');
                login.textContent = 'Sign in';
                login.className = 'notification-dropdown__login';
                container.appendChild(login);

                state.sessionExpired = true;
            }
        } finally {
            if (requestId === state.dropdownRequestId) {
                state.loadingDropdown = false;
            }
        }
    }

    /**
     * Mark a single notification as read and update visible lists.
     *
     * @param {string|number} notificationId Notification identifier.
     * @returns {Promise<void>}
     */
    async function markAsRead(notificationId) {
        const id = String(notificationId || '');

        if (!id || state.markingIds.has(id)) {
            return;
        }

        state.markingIds.add(id);
        setReadButtonState(id, true);

        try {
            await request(
                '/api/notifications/' + encodeURIComponent(id) + '/read',
                { method: 'PATCH' }
            );

            markNotificationInDom(id);
            updateUnreadCount(Math.max(0, state.unreadCount - 1));

            await Promise.all([
                loadUnreadCount(),
                reloadVisibleLists(),
            ]);
        } catch (error) {
            showOperationError(error);
            setReadButtonState(id, false);
        } finally {
            state.markingIds.delete(id);
            setReadButtonState(id, false);
        }
    }

    /**
     * Mark all notifications as read and update the UI.
     *
     * @returns {Promise<void>}
     */
    async function markAllAsRead() {
        if (state.markingAll || state.unreadCount === 0) {
            return;
        }

        state.markingAll = true;

        document.querySelectorAll(selectors.markAll).forEach(function (button) {
            button.disabled = true;
            button.dataset.originalText = button.textContent;
            button.textContent = 'Marking…';
        });

        try {
            await request('/api/notifications/read-all', {
                method: 'PATCH',
            });

            updateUnreadCount(0);

            await Promise.all([
                reloadVisibleLists(),
                loadUnreadCount(),
            ]);
        } catch (error) {
            showOperationError(error);
        } finally {
            state.markingAll = false;

            document.querySelectorAll(selectors.markAll).forEach(function (button) {
                button.textContent = button.dataset.originalText || 'Mark all as read';
                delete button.dataset.originalText;
                button.disabled = state.unreadCount === 0;
            });
        }
    }

    /**
     * Disable or restore a notification's read-action button.
     *
     * @param {string} id Notification identifier.
     * @param {boolean} busy Whether the action is in progress.
     */
    function setReadButtonState(id, busy) {
        document.querySelectorAll('[data-notification-read]').forEach(function (button) {
            if (button.dataset.notificationRead !== id) {
                return;
            }

            button.disabled = busy;
            button.textContent = busy ? 'Saving…' : 'Mark as read';
        });
    }

    /**
     * Mark matching rendered notifications as read without a page reload.
     *
     * @param {string} id Notification identifier.
     */
    function markNotificationInDom(id) {
        document.querySelectorAll('[data-notification-id]').forEach(function (item) {
            if (item.dataset.notificationId !== id) {
                return;
            }

            item.classList.remove('notification-item--unread');

            const button = item.querySelector('[data-notification-read]');

            if (button) {
                button.remove();
            }
        });
    }

    /**
     * Reload notification lists that are currently present in the document.
     *
     * @returns {Promise<void>}
     */
    async function reloadVisibleLists() {
        const tasks = [];

        if (document.querySelector(selectors.page)) {
            state.loadingList = false;
            tasks.push(loadPage(state.page));
        }

        const dropdown = document.querySelector(selectors.dropdownContent);

        if (dropdown && dropdown.closest('.show')) {
            state.loadingDropdown = false;
            tasks.push(loadDropdown());
        }

        await Promise.all(tasks);
    }

    /**
     * Display an operation error in the most relevant available container.
     *
     * @param {Error} error Operation error.
     */
    function showOperationError(error) {
        const pageError = document.querySelector(selectors.pageError);

        if (pageError) {
            showError(pageError, error.message, error.sessionExpired);
        }

        const dropdown = document.querySelector(selectors.dropdownContent);

        if (!pageError && dropdown) {
            dropdown.replaceChildren();

            const message = document.createElement('p');
            message.className = 'notification-dropdown__status';
            message.textContent = error.message;
            dropdown.appendChild(message);

            if (error.sessionExpired) {
                const login = document.createElement('a');
                login.href = apiUrl('/login');
                login.textContent = 'Sign in';
                dropdown.appendChild(login);
            }
        }

        if (error.sessionExpired) {
            state.sessionExpired = true;
        }
    }

    /**
     * Register notification UI interactions.
     *
     * @returns {void}
     */
    function bindEvents() {
        document.addEventListener('click', function (event) {
            const readButton = event.target.closest('[data-notification-read]');

            if (readButton) {
                event.preventDefault();
                markAsRead(readButton.dataset.notificationRead);
                return;
            }

            const markAllButton = event.target.closest(selectors.markAll);

            if (markAllButton) {
                event.preventDefault();
                markAllAsRead();
                return;
            }

            const pageButton = event.target.closest('[data-notifications-page]');

            if (pageButton) {
                event.preventDefault();

                const page = Number(pageButton.dataset.notificationsPage);

                if (page >= 1 && page <= state.totalPages) {
                    loadPage(page);
                }

                return;
            }

            const refreshButton = event.target.closest(selectors.refresh);

            if (refreshButton) {
                event.preventDefault();
                loadPage(state.page);
                loadUnreadCount();
                return;
            }

            const dropdownToggle = event.target.closest(selectors.dropdownToggle);

            if (dropdownToggle) {
                loadDropdown();
            }
        });
    }

    /**
     * Initialize the notification page and navbar dropdown.
     *
     * @returns {void}
     */
    function init() {
        bindEvents();
        loadUnreadCount();

        if (document.querySelector(selectors.page)) {
            loadPage(1);
        }

        const dropdown = document.querySelector(selectors.dropdownContent);

        if (dropdown) {
            dropdown.addEventListener('shown.bs.dropdown', loadDropdown);
        }
    }

    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Notifications = {
        init: init,
        loadPage: loadPage,
        loadUnreadCount: loadUnreadCount,
        loadDropdown: loadDropdown,
        markAsRead: markAsRead,
        markAllAsRead: markAllAsRead,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();