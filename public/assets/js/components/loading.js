'use strict';

/**
 * Campus Service Booking System
 *
 * Reusable loading-state component.
 *
 * Responsibilities:
 * - Manage button loading states.
 * - Manage container loading overlays.
 * - Restore UI state after AJAX completion.
 *
 * This component does not perform AJAX requests.
 */

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Loading = {
    button: function (button, loadingText = 'Loading...') {
        const $button = $(button);

        if (!$button.length) {
            return;
        }

        if ($button.data('app-loading')) {
            return;
        }

        $button.data('app-loading', true);

        $button.data(
            'app-loading-original-html',
            $button.html()
        );

        $button.data(
            'app-loading-original-disabled',
            $button.prop('disabled')
        );

        const spinner = $('<span>', {
            class: 'spinner-border spinner-border-sm me-2',
            role: 'status',
            'aria-hidden': 'true'
        });

        $button
            .prop('disabled', true)
            .attr('aria-busy', 'true')
            .empty()
            .append(spinner)
            .append(
                $('<span>', {
                    class: 'app-loading-text',
                    text: loadingText
                })
            );
    },

    resetButton: function (button) {
        const $button = $(button);

        if (!$button.length) {
            return;
        }

        if (!$button.data('app-loading')) {
            return;
        }

        const originalHtml = $button.data(
            'app-loading-original-html'
        );

        const originalDisabled = $button.data(
            'app-loading-original-disabled'
        );

        $button
            .html(originalHtml ?? '')
            .prop(
                'disabled',
                originalDisabled ?? false
            )
            .removeAttr('aria-busy')
            .removeData('app-loading')
            .removeData('app-loading-original-html')
            .removeData('app-loading-original-disabled');
    },

    start: function (
        container,
        message = 'Loading...'
    ) {
        const $container = $(container);

        if (!$container.length) {
            return;
        }

        if ($container.find('> .app-loading-overlay').length) {
            return;
        }

        if (!$container.hasClass('app-loading-container')) {
            $container.addClass(
                'app-loading-container'
            );
        }

        const $overlay = $('<div>', {
            class: 'app-loading-overlay',
            role: 'status',
            'aria-live': 'polite',
            'aria-busy': 'true'
        });

        const $content = $('<div>', {
            class: 'app-loading text-muted'
        });

        $('<span>', {
            class: 'spinner-border spinner-border-sm',
            role: 'status',
            'aria-hidden': 'true'
        }).appendTo($content);

        $('<span>', {
            class: 'app-loading-text',
            text: message
        }).appendTo($content);

        $overlay.append($content);

        $container
            .attr('aria-busy', 'true')
            .append($overlay);
    },

    stop: function (container) {
        const $container = $(container);

        if (!$container.length) {
            return;
        }

        $container
            .find('> .app-loading-overlay')
            .remove();

        $container
            .removeAttr('aria-busy')
            .removeClass('app-loading-container');
    },

    isLoading: function (element) {
        return $(element).data('app-loading') === true;
    }
};