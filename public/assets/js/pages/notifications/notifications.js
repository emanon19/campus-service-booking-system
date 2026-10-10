'use strict';

(function () {
    const App = window.App = window.App || {};
    App.Pages = App.Pages || {};
    App.Pages.Notifications = App.Pages.Notifications || {};

    const state = {
        page: 1,
        perPage: 20,
        totalPages: 1,
        loadingList: false,
        loadingBadge: false
    };

    function baseUrl() {
        const meta = document.querySelector('meta[name="app-base-url"]');
        return meta ? meta.content.replace(/\/$/, '') : '';
    }

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function escapeText(value) {
        return String(value ?? '');
    }

    async function request(url, options) {
        const settings = options || {};
        const headers = new Headers(settings.headers || {});
        headers.set('Accept', 'application/json');

        if (settings.method && !['GET', 'HEAD', 'OPTIONS'].includes(settings.method.toUpperCase())) {
            const token = csrfToken();

            if (token) {
                headers.set('X-CSRF-Token', token);
            }
        }

        const response = await fetch(url, {
            ...settings,
            headers,
            credentials: 'same-origin'
        });

        let payload;

        try {
            payload = await response.json();
        } catch (error) {
            throw new Error('The server returned an invalid response.');
        }

        if (!response.ok || payload.success === false) {
            const message = payload?.error?.message
                || payload?.message
                || 'The request could not be completed.';

            throw new Error(message);
        }

        return payload;
    }

    function responseData(payload) {
        return payload && payload.data !== undefined
            ? payload.data
            : payload;
    }

    function notificationId(item) {
        return item?.id ?? item?.notification_id ?? '';
    }

    function notificationTitle(item) {
        return item?.title
            || item?.subject
            || formatType(item?.type)
            || 'Notification';
    }

    function notificationMessage(item) {
        return item?.message
            || item?.content
            || item?.body
            || '';
    }

    function isRead(item) {
        return Boolean(
            item?.is_read
            ?? item?.read
            ?? item?.read_at
            ?? false
        );
    }

    function formatType(type) {
        if (!type) {
            return '';
        }

        return String(type)
            .toLowerCase()
            .replaceAll('_', ' ')
            .replace(/\b\w/g, character => character.toUpperCase());
    }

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
            timeStyle: 'short'
        }).format(date);
    }

    function setError(element, message) {
        if (!element) {
            return;
        }

        element.textContent = message || '';
        element.hidden = !message;
    }

    function showLoading(container, message) {
        if (!container) {
            return;
        }

        container.replaceChildren();

        const wrapper = document.createElement('div');
        wrapper.className = 'notification-state';

        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm';
        spinner.setAttribute('role', 'status');

        const label = document.createElement('span');
        label.textContent = message || 'Loading…';

        wrapper.append(spinner, label);
        container.append(wrapper);
    }

    function showEmpty(container, message) {
        if (!container) {
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'notification-state notification-empty';

        const title = document.createElement('strong');
        title.textContent = message || 'You’re all caught up.';

        const detail = document.createElement('span');
        detail.textContent = 'New booking updates will appear here.';

        wrapper.replaceChildren(title, detail);
        container.replaceChildren(wrapper);
    }

    function renderNotification(item, fullPage) {
        const id = notificationId(item);
        const read = isRead(item);

        const element = document.createElement(fullPage ? 'article' : 'a');
        element.className = 'notification-item' + (read ? '' : ' is-unread');

        if (!fullPage) {
            element.href = baseUrl() + '/notifications';
        }

        const indicator = document.createElement('span');
        indicator.className = 'notification-indicator';
        indicator.setAttribute('aria-hidden', 'true');

        const body = document.createElement('div');
        body.className = 'notification-item-body';

        const heading = document.createElement('div');
        heading.className = 'notification-item-heading';

        const title = document.createElement('strong');
        title.className = 'notification-item-title';
        title.textContent = notificationTitle(item);

        const date = document.createElement('time');
        date.className = 'notification-item-date';
        const rawDate = item?.created_at || item?.createdAt || '';
        date.textContent = formatDate(rawDate);

        if (rawDate) {
            date.dateTime = String(rawDate);
        }

        heading.append(title, date);

        const message = document.createElement('p');
        message.className = 'notification-item-message';
        message.textContent = notificationMessage(item);

        body.append(heading, message);

        if (fullPage && !read && id !== '') {
            const markButton = document.createElement('button');
            markButton.type = 'button';
            markButton.className = 'btn btn-sm btn-outline-primary mt-2';
            markButton.textContent = 'Mark as read';
            markButton.dataset.notificationMarkRead = String(id);
            markButton.setAttribute(
                'aria-label',
                'Mark notification as read: ' + notificationTitle(item)
            );
            body.append(markButton);
        }

        element.append(indicator, body);
        return element;
    }

    function setUnreadCount(count) {
        const normalizedCount = Math.max(0, Number(count) || 0);
        const badge = document.querySelector('#notificationUnreadBadge');

        if (badge) {
            badge.textContent = normalizedCount > 99 ? '99+' : String(normalizedCount);
            badge.hidden = normalizedCount === 0;
            badge.setAttribute(
                'aria-label',
                normalizedCount + ' unread notifications'
            );
        }

        document.querySelectorAll('[data-notifications-unread-total]')
            .forEach(element => {
                element.textContent = String(normalizedCount);
            });
    }

    async function loadUnreadCount() {
        if (state.loadingBadge) {
            return;
        }

        state.loadingBadge = true;

        try {
            const payload = await request(
                baseUrl() + '/api/notifications/unread-count'
            );
            const data = responseData(payload);

            setUnreadCount(data?.unread_count ?? data?.count ?? 0);
        } catch (error) {
            const badge = document.querySelector('#notificationUnreadBadge');

            if (badge) {
                badge.hidden = true;
            }
        } finally {
            state.loadingBadge = false;
        }
    }

    async function loadDropdown() {
        const container = document.querySelector('#notificationDropdownContent');

        if (!container) {
            return;
        }

        showLoading(container, 'Loading notifications…');

        try {
            const payload = await request(
                baseUrl() + '/api/notifications?page=1&per_page=5'
            );
            const data = responseData(payload);
            const items = Array.isArray(data?.items)
                ? data.items
                : Array.isArray(data)
                    ? data
                    : [];

            if (items.length === 0) {
                showEmpty(container, 'No notifications yet.');
                return;
            }

            container.replaceChildren();

            items.slice(0, 5).forEach(item => {
                container.append(renderNotification(item, false));
            });
        } catch (error) {
            container.replaceChildren();

            const message = document.createElement('div');
            message.className = 'notification-state notification-error';
            message.textContent = error.message || 'Could not load notifications.';
            container.append(message);
        }
    }

    function paginationData(data) {
        const pagination = data?.pagination || data?.meta || {};

        const total = Number(
            pagination.total
            ?? pagination.total_items
            ?? pagination.total_count
            ?? 0
        );

        const perPage = Number(
            pagination.per_page
            ?? pagination.perPage
            ?? state.perPage
        ) || state.perPage;

        const totalPages = Number(
            pagination.total_pages
            ?? pagination.last_page
            ?? Math.ceil(total / perPage)
        ) || 1;

        return {
            total,
            totalPages: Math.max(1, totalPages),
            currentPage: Number(
                pagination.current_page
                ?? pagination.page
                ?? state.page
            ) || state.page
        };
    }

    async function loadPage() {
        const page = document.querySelector('[data-notifications-page]');

        if (!page || state.loadingList) {
            return;
        }

        state.loadingList = true;

        const list = page.querySelector('[data-notifications-list]');
        const errorBox = page.querySelector('[data-notifications-error]');
        const pagination = page.querySelector('[data-notifications-pagination]');

        setError(errorBox, '');
        list.setAttribute('aria-busy', 'true');
        showLoading(list, 'Loading notifications…');

        try {
            const url = new URL(
                page.dataset.apiUrl || baseUrl() + '/api/notifications',
                window.location.origin
            );

            url.searchParams.set('page', String(state.page));
            url.searchParams.set('per_page', String(state.perPage));

            const payload = await request(url.toString());
            const data = responseData(payload);
            const items = Array.isArray(data?.items)
                ? data.items
                : Array.isArray(data)
                    ? data
                    : [];

            const pageInfo = paginationData(data);
            state.page = pageInfo.currentPage;
            state.totalPages = pageInfo.totalPages;

            if (items.length === 0) {
                showEmpty(list, 'No notifications yet.');
            } else {
                list.replaceChildren();

                items.forEach(item => {
                    list.append(renderNotification(item, true));
                });
            }

            const pageLabel = page.querySelector('[data-notifications-page-label]');
            const previous = page.querySelector('[data-notifications-previous]');
            const next = page.querySelector('[data-notifications-next]');

            pageLabel.textContent = 'Page ' + state.page + ' of ' + state.totalPages;
            previous.disabled = state.page <= 1;
            next.disabled = state.page >= state.totalPages;
            pagination.hidden = state.totalPages <= 1;

            if (data?.unread_count !== undefined) {
                setUnreadCount(data.unread_count);
            } else {
                await loadUnreadCount();
            }
        } catch (error) {
            list.replaceChildren();

            const message = document.createElement('div');
            message.className = 'notification-state notification-error';
            message.textContent = error.message || 'Could not load notifications.';
            list.append(message);

            setError(errorBox, 'Notifications could not be loaded. Please try again.');
        } finally {
            list.setAttribute('aria-busy', 'false');
            state.loadingList = false;
        }
    }

    async function markRead(id, button) {
        if (!id || (button && button.disabled)) {
            return;
        }

        if (button) {
            button.disabled = true;
            button.textContent = 'Updating…';
        }

        try {
            await request(
                baseUrl() + '/api/notifications/' + encodeURIComponent(id) + '/read',
                { method: 'PATCH' }
            );

            await Promise.all([
                loadPage(),
                loadDropdown(),
                loadUnreadCount()
            ]);
        } catch (error) {
            if (button) {
                button.disabled = false;
                button.textContent = 'Mark as read';
            }

            const page = document.querySelector('[data-notifications-page]');
            const errorBox = page?.querySelector('[data-notifications-error]');

            if (errorBox) {
                setError(errorBox, error.message || 'Could not update notification.');
            }
        }
    }

    async function markAllRead(button) {
        if (button && button.disabled) {
            return;
        }

        if (button) {
            button.disabled = true;
        }

        try {
            await request(
                baseUrl() + '/api/notifications/read-all',
                { method: 'PATCH' }
            );

            await Promise.all([
                loadPage(),
                loadDropdown(),
                loadUnreadCount()
            ]);
        } catch (error) {
            const page = document.querySelector('[data-notifications-page]');
            const errorBox = page?.querySelector('[data-notifications-error]');

            if (errorBox) {
                setError(errorBox, error.message || 'Could not mark notifications as read.');
            } else {
                const dropdown = document.querySelector('#notificationDropdownContent');

                if (dropdown) {
                    const message = document.createElement('div');
                    message.className = 'notification-state notification-error';
                    message.textContent = error.message || 'Could not update notifications.';
                    dropdown.replaceChildren(message);
                }
            }
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    }

    function bindEvents() {
        document.addEventListener('click', event => {
            const markButton = event.target.closest('[data-notification-mark-read]');

            if (markButton) {
                event.preventDefault();
                event.stopPropagation();
                markRead(markButton.dataset.notificationMarkRead, markButton);
                return;
            }

            const markAllButton = event.target.closest('[data-notifications-mark-all]');

            if (markAllButton) {
                event.preventDefault();
                markAllRead(markAllButton);
                return;
            }

            if (event.target.closest('[data-notifications-refresh]')) {
                state.page = 1;
                loadPage();
                loadUnreadCount();
                return;
            }

            if (event.target.closest('[data-notifications-previous]')) {
                if (state.page > 1) {
                    state.page--;
                    loadPage();
                }
                return;
            }

            if (event.target.closest('[data-notifications-next]')) {
                if (state.page < state.totalPages) {
                    state.page++;
                    loadPage();
                }
            }
        });

        const dropdownToggle = document.querySelector('#notificationDropdownToggle');

        if (dropdownToggle) {
            dropdownToggle.addEventListener('show.bs.dropdown', () => {
                loadDropdown();
                loadUnreadCount();
            });
        }
    }

    function init() {
        bindEvents();
        loadUnreadCount();

        if (document.querySelector('#notificationDropdownContent')) {
            loadDropdown();
        }

        if (document.querySelector('[data-notifications-page]')) {
            loadPage();
        }
    }

    App.Pages.Notifications.init = init;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();