<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$sourcePath =
    $projectRoot .
    '/public/assets/js/pages/bookings/bookings.js';

if (!is_file($sourcePath)) {
    fwrite(
        STDERR,
        "FAIL: Booking JavaScript file was not found.\n"
    );

    exit(1);
}

$source = file_get_contents($sourcePath);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Booking JavaScript file could not be read.\n"
    );

    exit(1);
}

$checks = [
    'Booking namespace exists' =>
        str_contains(
            $source,
            'window.App.Pages.Bookings'
        ),

    'Availability client is used' =>
        str_contains(
            $source,
            'window.App.Pages.Bookings.Availability'
        ),

    'Availability check method is called' =>
        str_contains(
            $source,
            '.Availability.check('
        ),

    'Resource ID is read from the booking page' =>
        str_contains(
            $source,
            'getResourceInput'
        ),

    'Booking date is included in availability check' =>
        str_contains(
            $source,
            'bookingDate'
        ),

    'Time slot ID is included in availability check' =>
        str_contains(
            $source,
            'timeSlotId'
        ),

    'Available status is handled' =>
        str_contains(
            $source,
            "'AVAILABLE'"
        ),

    'Booked status is handled' =>
        str_contains(
            $source,
            "'BOOKED'"
        ),

    'Inactive resource status is handled' =>
        str_contains(
            $source,
            "'RESOURCE_INACTIVE'"
        ),

    'Inactive time-slot status is handled' =>
        str_contains(
            $source,
            "'TIME_SLOT_INACTIVE'"
        ),

    'Policy-blocked status is handled' =>
        str_contains(
            $source,
            "'POLICY_BLOCKED'"
        ),

    'Availability feedback container exists' =>
        str_contains(
            $source,
            'booking-availability-feedback'
        ),

    'Availability loading feedback exists' =>
        str_contains(
            $source,
            'Checking resource availability...'
        ),

    'Unavailable slots are disabled' =>
        str_contains(
            $source,
            'selected.disabled = true'
        ),

    'Availability errors are displayed' =>
        str_contains(
            $source,
            'Unable to check resource availability.'
        ),

    'Stale availability responses are ignored' =>
        str_contains(
            $source,
            'availabilityRequestId'
        ),

    'Availability is checked after time-slot selection' =>
        str_contains(
            $source,
            'handleTimeSlotSelection'
        )
        && str_contains(
            $source,
            'checkAvailability();'
        ),

    'Availability is checked after resource changes' =>
        str_contains(
            $source,
            'handleResourceChange'
        ),

    'Booking submission is not implemented' =>
        !str_contains(
            $source,
            "App.Pages.Bookings.Api.create"
        ),

    'Booking POST endpoint is not implemented' =>
        !str_contains(
            $source,
            "'/api/bookings'"
        ),
];

$failed = false;

foreach ($checks as $description => $passed) {
    if ($passed) {
        echo "PASS: {$description}.\n";
        continue;
    }

    echo "FAIL: {$description}.\n";
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "\nAll Booking availability feedback tests passed.\n";