<?php

declare(strict_types=1);

$files = [
    dirname(__DIR__, 2)
        . '/public/assets/js/pages/time-slots/time-slots.js',

    dirname(__DIR__, 2)
        . '/public/assets/js/pages/time-slots/time-slots-page.js',
];

foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Required file does not exist: %s\n",
                $file
            )
        );
        exit(1);
    }

    $content = file_get_contents($file);

    if ($content === false) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Required file could not be read: %s\n",
                $file
            )
        );
        exit(1);
    }

    if (!str_contains($content, "'use strict';")) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Strict mode is missing: %s\n",
                $file
            )
        );
        exit(1);
    }
}

$apiContent = file_get_contents($files[0]);

if ($apiContent === false) {
    fwrite(
        STDERR,
        "FAIL: Time slot API client could not be read.\n"
    );
    exit(1);
}

$requiredApiMethods = [
    'function getApiBase',
    'function list',
    'function find',
    'function create',
    'function update',
    'function remove',
    'function activate',
    'function deactivate',
    'App.Core.Ajax.get',
    'App.Core.Ajax.post',
    'App.Core.Ajax.put',
    'App.Core.Ajax.delete',
    'App.Core.Ajax.patch',
];

foreach ($requiredApiMethods as $fragment) {
    if (!str_contains($apiContent, $fragment)) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Missing AJAX API fragment: %s\n",
                $fragment
            )
        );
        exit(1);
    }
}

$pageContent = file_get_contents($files[1]);

if ($pageContent === false) {
    fwrite(
        STDERR,
        "FAIL: Time slot page JavaScript could not be read.\n"
    );
    exit(1);
}

$requiredPageFragments = [
    'timeSlotsPage',
    'time-slot-table-body',
    'time-slot-pagination',
    'time-slot-form',
    'time-slot-filter-button',
    'time-slot-reset-button',
    'time-slot-add-button',
    'data-time-slot-action="edit"',
    'data-time-slot-action="delete"',
    'data-time-slot-action="activate"',
    'data-time-slot-action="deactivate"',
    'data-time-slot-page',
    'App.Pages.TimeSlots.Api',
    'App.Core.Response',
];

foreach ($requiredPageFragments as $fragment) {
    if (!str_contains($pageContent, $fragment)) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Missing page JavaScript fragment: %s\n",
                $fragment
            )
        );
        exit(1);
    }
}

fwrite(
    STDOUT,
    "PASS: Time slot AJAX assets contain the required API and page behavior.\n"
);