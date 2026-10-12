/**
 * Handles logout requests for the application.
 */
(() => {
    'use strict';

    const scriptUrl = document.currentScript?.src ?? '';
    const appBaseUrl = scriptUrl
        ? new URL('../../../../', scriptUrl).href.replace(/\/$/, '')
        : window.location.origin;

    const loginUrl = `${appBaseUrl}/public/login`;

    function getCsrfToken() {
        return (
            document.querySelector('meta[name="csrf-token"]')?.content ||
            document.querySelector('input[name="csrf_token"]')?.value ||
            document.querySelector('input[name="_csrf_token"]')?.value ||
            document.querySelector('[data-csrf-token]')?.dataset.csrfToken ||
            ''
        );
    }

    function getLogoutUrl(element) {
        const form = element.closest('form');

        return (
            element.dataset.logoutUrl ||
            form?.action ||
            `${appBaseUrl}/api/auth/logout`
        );
    }

    async function logout(element) {
        if (element.dataset.logoutPending === 'true') {
            return;
        }

        element.dataset.logoutPending = 'true';
        element.setAttribute('aria-busy', 'true');

        const csrfToken = getCsrfToken();
        const url = getLogoutUrl(element);

        const headers = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        };

        if (csrfToken) {
            headers['X-CSRF-Token'] = csrfToken;
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers,
                body: JSON.stringify(
                    csrfToken ? { csrf_token: csrfToken } : {}
                ),
                redirect: 'follow',
            });

            const contentType = response.headers.get('content-type') || '';
            const result = contentType.includes('application/json')
                ? await response.json()
                : null;

            if (
                !response.ok ||
                (result && result.success === false)
            ) {
                throw new Error(
                    result?.error?.message ||
                    `Logout failed (HTTP ${response.status}).`
                );
            }

            window.location.replace(loginUrl);
        } catch (error) {
            console.error('Logout failed:', error);
            element.dataset.logoutPending = 'false';
            element.removeAttribute('aria-busy');

            window.alert(
                error instanceof Error
                    ? error.message
                    : 'Unable to log out. Please try again.'
            );
        }
    }

    document.addEventListener('click', (event) => {
        const element = event.target instanceof Element
            ? event.target.closest(
                '[data-action="logout"], [data-logout], ' +
                '.js-logout, [data-logout-url]'
            )
            : null;

        if (!element) {
            return;
        }

        event.preventDefault();
        void logout(element);
    });
})();