<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$file = $root
    . '/public/assets/js/pages/bookings/bookings.js';

if (!is_file($file)) {
    fwrite(
        STDERR,
        "FAIL: Booking page JavaScript file not found.\n"
    );

    exit(1);
}

$source = file_get_contents($file);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Unable to read booking page JavaScript file.\n"
    );

    exit(1);
}

$tests = [
    'Booking page namespace is defined.' =>
        str_contains(
            $source,
            'window.App.Pages.Bookings'
        ),

    'Time slot API client is used.' =>
        str_contains(
            $source,
            'window.App.Pages.TimeSlots.Api'
        ),

    'Time slots are filtered by booking date.' =>
        str_contains(
            $source,
            'slot_date: date'
        ),

    'Only active time slots are requested.' =>
        str_contains(
            $source,
            'is_active: 1'
        ),

    'Time slot state is maintained.' =>
        str_contains(
            $source,
            'timeSlotId: null'
        ),

    'Time slot selection is validated.' =>
        str_contains(
            $source,
            'function setTimeSlotId'
        ),

    'Time slot selection is exposed.' =>
        str_contains(
            $source,
            'Page.getTimeSlotId'
        ),

    'Time slot selection event is bound.' =>
        str_contains(
            $source,
            'data-booking-time-slot-id'
        ),

    'Time slot loading is implemented.' =>
        str_contains(
            $source,
            'function loadTimeSlots'
        ),

    'Booking creation is not implemented.' =>
        !str_contains(
            $source,
            '/api/bookings'
        ),

    'Availability checking is not implemented in this task.' =>
        !str_contains(
            $source,
            'Availability.check'
        ),
];

$failed = false;

foreach ($tests as $name => $passed) {
    if ($passed) {
        echo "PASS: {$name}\n";
        continue;
    }

    echo "FAIL: {$name}\n";
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "\nAll Booking slot-selection tests passed.\n";