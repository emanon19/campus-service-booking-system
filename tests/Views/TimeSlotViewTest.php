<?php

declare(strict_types=1);

$viewPath = dirname(__DIR__, 2)
    . '/resources/views/admin/time-slots.php';

if (!is_file($viewPath)) {
    fwrite(
        STDERR,
        "FAIL: Time slot admin view does not exist.\n"
    );
    exit(1);
}

$content = file_get_contents($viewPath);

if ($content === false) {
    fwrite(
        STDERR,
        "FAIL: Time slot admin view could not be read.\n"
    );
    exit(1);
}

$requiredFragments = [
    'id="timeSlotsPage"',
    'data-api-url',
    'data-page-url',

    'id="time-slot-list-alert"',
    'id="time-slot-add-button"',

    'id="time-slot-date-filter"',
    'id="time-slot-date-from-filter"',
    'id="time-slot-date-to-filter"',
    'id="time-slot-peak-filter"',
    'id="time-slot-active-filter"',
    'id="time-slot-filter-button"',
    'id="time-slot-reset-button"',

    'id="time-slot-table"',
    'id="time-slot-table-body"',
    'id="time-slot-pagination"',

    'id="timeSlotModal"',
    'id="time-slot-form"',
    'id="time-slot-form-alert"',
    'id="time-slot-id"',
    'id="time-slot-slot-date"',
    'id="time-slot-start-time"',
    'id="time-slot-end-time"',
    'id="time-slot-is-peak"',
    'id="time-slot-is-active"',
    'id="time-slot-save-button"',
];

foreach ($requiredFragments as $fragment) {
    if (!str_contains($content, $fragment)) {
        fwrite(
            STDERR,
            sprintf(
                "FAIL: Missing view fragment: %s\n",
                $fragment
            )
        );
        exit(1);
    }
}

fwrite(
    STDOUT,
    "PASS: Time slot admin view contains all required elements.\n"
);