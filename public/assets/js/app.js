'use strict';

/**
 * Campus Service Booking System
 *
 * Application bootstrap.
 *
 * Feature-specific initialization belongs in page scripts.
 */

window.App = window.App || {};

window.App.Boot = {
    init: function () {
        if (
            window.App.Components &&
            window.App.Components.Modal &&
            typeof window.App.Components.Modal.bindAll ===
                'function'
        ) {
            window.App.Components.Modal.bindAll();
        }
    }
};

if (
    window.App.Core &&
    typeof window.App.Core.ready === 'function'
) {
    window.App.Core.ready(function () {
        window.App.Boot.init();
    });
}