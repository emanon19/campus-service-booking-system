'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Table = {
    /**
     * Escape a value for safe HTML output.
     *
     * @param {*} value
     * @returns {string}
     */
    escape: function (value) {
        return $('<div>')
            .text(value ?? '')
            .html();
    },

    /**
     * Create an empty table row.
     *
     * @param {number} columnCount
     * @param {string} message
     * @returns {jQuery}
     */
    createEmptyRow: function (
        columnCount,
        message = 'No records found.'
    ) {
        const $row = $('<tr>');

        $('<td>', {
            colspan: Math.max(
                1,
                Number(columnCount) || 1
            ),
            class: 'text-center text-muted py-4',
            text: message
        }).appendTo($row);

        return $row;
    },

    /**
     * Clear table body.
     *
     * @param {string|HTMLElement|jQuery} table
     */
    clear: function (table) {
        $(table)
            .find('tbody')
            .empty();
    },

    /**
     * Show an empty-state row.
     *
     * @param {string|HTMLElement|jQuery} table
     * @param {string} message
     */
    showEmpty: function (
        table,
        message = 'No records found.'
    ) {
        const $table = $(table);

        const columnCount = $table
            .find('thead th')
            .length;

        $table
            .find('tbody')
            .empty()
            .append(
                this.createEmptyRow(
                    columnCount || 1,
                    message
                )
            );
    },

    /**
     * Create a table cell.
     *
     * @param {*} value
     * @returns {jQuery}
     */
    createCell: function (value) {
        return $('<td>', {
            text: value ?? ''
        });
    },

    /**
     * Create a table row from values.
     *
     * Values are inserted as text, not HTML.
     *
     * @param {Array} values
     * @returns {jQuery}
     */
    createRow: function (values = []) {
        const $row = $('<tr>');

        values.forEach(function (value) {
            $row.append(
                window.App.Components.Table
                    .createCell(value)
            );
        });

        return $row;
    },

    /**
     * Render table rows.
     *
     * @param {string|HTMLElement|jQuery} table
     * @param {Array} rows
     */
    renderRows: function (
        table,
        rows = []
    ) {
        const $table = $(table);
        const $tbody = $table.find('tbody');

        if (!$tbody.length) {
            return;
        }

        $tbody.empty();

        if (
            !Array.isArray(rows) ||
            rows.length === 0
        ) {
            this.showEmpty($table);

            return;
        }

        rows.forEach(function (row) {
            if (row instanceof $) {
                $tbody.append(row);

                return;
            }

            $tbody.append(
                window.App.Components.Table
                    .createRow(row)
            );
        });
    },

    /**
     * Render table rows using a custom renderer.
     *
     * The renderer is responsible for returning
     * a <tr> element or jQuery object.
     *
     * @param {string|HTMLElement|jQuery} table
     * @param {Array} rows
     * @param {Function} renderer
     */
    render: function (
        table,
        rows = [],
        renderer
    ) {
        const $table = $(table);
        const $tbody = $table.find('tbody');

        if (!$tbody.length) {
            return;
        }

        $tbody.empty();

        if (
            !Array.isArray(rows) ||
            rows.length === 0
        ) {
            this.showEmpty($table);

            return;
        }

        if (typeof renderer !== 'function') {
            this.renderRows(
                $table,
                rows
            );

            return;
        }

        rows.forEach(function (
            row,
            index
        ) {
            const rendered = renderer(
                row,
                index
            );

            if (
                rendered instanceof $ ||
                rendered instanceof HTMLElement
            ) {
                $tbody.append(rendered);
            }
        });
    },

    /**
     * Create a standard table action button.
     *
     * @param {Object} options
     * @returns {jQuery}
     */
    createActionButton: function (
        options = {}
    ) {
        const {
            label = 'Action',
            icon = null,
            className = 'btn btn-sm btn-outline-primary',
            type = 'button',
            title = null,
            onClick = null
        } = options;

        const $button = $('<button>', {
            type,
            class: className,
            title: title || label,
            'aria-label': title || label
        });

        if (icon) {
            $('<i>', {
                class: icon,
                'aria-hidden': 'true'
            }).appendTo($button);

            $button.append(' ');
        }

        $button.append(
            $('<span>', {
                text: label
            })
        );

        if (typeof onClick === 'function') {
            $button.on(
                'click',
                onClick
            );
        }

        return $button;
    }
};