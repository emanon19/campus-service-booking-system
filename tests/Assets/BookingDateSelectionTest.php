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

    'Booking page element is used.' =>
        str_contains(
            $source,
            "'bookingsPage'"
        ),

    'Booking date input is used.' =>
        str_contains(
            $source,
            "'#booking-date'"
        ),

    'Booking date state is maintained.' =>
        str_contains(
            $source,
            'bookingDate'
        ),

    'Booking date validation is implemented.' =>
        str_contains(
            $source,
            'function isValidDate'
        ),

    'Booking date change handler is implemented.' =>
        str_contains(
            $source,
            'function handleDateChange'
        ),

    'Booking date change event is bound.' =>
        str_contains(
            $source,
            "'change'"
        ),

    'Selected booking date is exposed.' =>
        str_contains(
            $source,
            'Page.getBookingDate'
        ),

    'Booking date setter is exposed.' =>
        str_contains(
            $source,
            'Page.setBookingDate'
        ),

    'Date selection does not submit a booking.' =>
        !str_contains(
            $source,
            '.post('
        ),

    'Date selection does not create a booking request.' =>
        !str_contains(
            $source,
            '/api/bookings'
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

echo "\nAll Booking date-selection tests passed.\n";