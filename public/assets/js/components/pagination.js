'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Pagination = {
    /**
     * Render Bootstrap pagination.
     *
     * @param {Object} options
     * @returns {jQuery}
     */
    render: function (options = {}) {
        const currentPage = Math.max(
            1,
            Number(options.currentPage || 1)
        );

        const totalPages = Math.max(
            1,
            Number(options.totalPages || 1)
        );

        const onPageChange =
            typeof options.onPageChange === 'function'
                ? options.onPageChange
                : function () {};

        const $nav = $('<nav>', {
            'aria-label': options.ariaLabel || 'Pagination'
        });

        const $list = $('<ul>', {
            class: 'pagination mb-0'
        });

        const addPage = (
            page,
            label,
            disabled = false,
            active = false
        ) => {
            const $item = $('<li>', {
                class: `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`
            });

            const $link = $('<button>', {
                type: 'button',
                class: 'page-link',
                text: label,
                'aria-label': label
            });

            if (active) {
                $link.attr('aria-current', 'page');
            }

            if (!disabled) {
                $link.on('click', function () {
                    onPageChange(page);
                });
            } else {
                $link.prop('disabled', true);
            }

            $item.append($link);
            $list.append($item);
        };

        addPage(
            currentPage - 1,
            'Previous',
            currentPage <= 1
        );

        for (let page = 1; page <= totalPages; page += 1) {
            addPage(
                page,
                String(page),
                false,
                page === currentPage
            );
        }

        addPage(
            currentPage + 1,
            'Next',
            currentPage >= totalPages
        );

        $nav.append($list);

        return $nav;
    }
};