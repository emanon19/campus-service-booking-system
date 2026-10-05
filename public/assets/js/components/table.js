'use strict';

window.App = window.App || {};
window.App.Components = window.App.Components || {};

window.App.Components.Table = {
    /**
     * Escape HTML to prevent inserting untrusted content as markup.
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
     * Create an empty-state row.
     *
     * @param {number} columnCount
     * @param {string} message
     * @returns {jQuery}
     */
    createEmptyRow: function (columnCount, message = 'No records found.') {
        const $row = $('<tr>');

        $('<td>', {
            colspan: columnCount,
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
     * Show an empty state inside a table.
     *
     * @param {string|HTMLElement|jQuery} table
     * @param {string} message
     */
    showEmpty: function (table, message = 'No records found.') {
        const $table = $(table);
        const columnCount = $table
            .find('thead th')
            .length;

        $table.find('tbody')
            .empty()
            .append(
                this.createEmptyRow(
                    columnCount || 1,
                    message
                )
            );
    }
};