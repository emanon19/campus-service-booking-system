<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$path = $projectRoot . '/public/assets/js/pages/bookings/bookings.js';

$source = is_file($path)
    ? (string) file_get_contents($path)
    : '';

$failures = 0;

/**
 * Assert a booking date-selection contract.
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
    'Booking page element is used.',
    str_contains(
        $source,
        'bookingsPage'
    )
);

assertContract(
    'Booking date input is used.',
    str_contains(
        $source,
        'booking-date'
    )
    || str_contains(
        $source,
        'booking_date'
    )
);

assertContract(
    'Booking date state is maintained.',
    str_contains(
        $source,
        'bookingDate'
    )
);

assertContract(
    'Booking date validation is implemented.',
    str_contains(
        $source,
        'isValidDate'
    )
    && (
        str_contains(
            $source,
            '\\d{4}-\\d{2}-\\d{2}'
        )
        || str_contains(
            $source,
            'getFullYear'
        )
        || str_contains(
            $source,
            'Date.parse'
        )
    )
);

assertContract(
    'Booking date change handler is implemented.',
    str_contains(
        $source,
        'handleDateChange'
    )
);

assertContract(
    'Booking date change event is bound.',
    (bool) preg_match(
        '/addEventListener\s*\(\s*[\'"]change[\'"]/i',
        $source
    )
);

assertContract(
    'Selected booking date is exposed.',
    str_contains(
        $source,
        'getBookingDate'
    )
);

assertContract(
    'Booking date setter is exposed.',
    str_contains(
        $source,
        'setBookingDate'
    )
);

assertContract(
    'Date selection does not submit a booking.',
    !preg_match(
        '/form\.submit\s*\(|\.submit\s*\(/i',
        $source
    )
);

assertContract(
    'Date selection does not create a booking request.',
    !preg_match(
        '/\/api\/bookings|createBooking/i',
        $source
    )
);

echo "\n";

if ($failures > 0) {
    echo "Booking date-selection tests failed: {$failures}\n";
    exit(1);
}

echo "All Booking date-selection tests passed.\n";