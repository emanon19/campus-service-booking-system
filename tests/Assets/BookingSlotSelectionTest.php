<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$path = $projectRoot . '/public/assets/js/pages/bookings/bookings.js';

$source = is_file($path)
    ? (string) file_get_contents($path)
    : '';

$failures = 0;

/**
 * Assert a booking time-slot selection contract.
 *
 * @param string $name Test name.
 * @param bool $condition Assertion result.
 */
function assertContract(
    string $name,
    bool $condition
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";

        return;
    }

    $failures++;

    echo "FAIL: {$name}\n";
}

assertContract(
    'Booking page namespace is defined.',
    str_contains(
        $source,
        'window.App.Pages.Bookings'
    )
);

assertContract(
    'Time slot API client is used.',
    str_contains(
        $source,
        'TimeSlots.Api.list'
    )
);

assertContract(
    'Time slots are filtered by booking date.',
    str_contains(
        $source,
        'slot_date'
    )
    && str_contains(
        $source,
        'bookingDate'
    )
);

assertContract(
    'Only active time slots are requested.',
    str_contains(
        $source,
        'is_active'
    )
);

assertContract(
    'Time slot state is maintained.',
    str_contains(
        $source,
        'timeSlotId'
    )
    && str_contains(
        $source,
        'timeSlots'
    )
);

assertContract(
    'Time slot selection is validated.',
    str_contains(
        $source,
        'normalizeTimeSlotId'
    )
);

assertContract(
    'Time slot selection is exposed.',
    str_contains(
        $source,
        'getTimeSlotId'
    )
    && str_contains(
        $source,
        'setTimeSlotId'
    )
);

assertContract(
    'Time slot selection event is bound.',
    str_contains(
        $source,
        'booking-time-slot-id'
    )
    && (
        str_contains(
            $source,
            'addEventListener'
        )
        || str_contains(
            $source,
            'on('
        )
    )
);

assertContract(
    'Time slot loading is implemented.',
    str_contains(
        $source,
        'loadTimeSlots'
    )
);

assertContract(
    'Booking creation is not implemented.',
    !preg_match(
        '/\/api\/bookings|createBooking/i',
        $source
    )
);

assertContract(
    'Time-slot selection remains separate from booking creation.',
    !preg_match(
        '/\/api\/bookings|createBooking/i',
        $source
    )
);

echo "\n";

if ($failures > 0) {
    echo "Booking slot-selection tests failed: {$failures}\n";
    exit(1);
}

echo "All Booking slot-selection tests passed.\n";