<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Support\BookingStatus;

$failures = 0;

$check = static function (
    string $description,
    bool $condition
) use (&$failures): void {
    if ($condition) {
        echo "PASS: {$description}" . PHP_EOL;
        return;
    }

    echo "FAIL: {$description}" . PHP_EOL;
    $failures++;
};

$check(
    'Pending can be approved',
    BookingStatus::canTransition('pending', 'approved')
);

$check(
    'Pending can be rejected',
    BookingStatus::canTransition('pending', 'rejected')
);

$check(
    'Pending can be cancelled',
    BookingStatus::canTransition('pending', 'cancelled')
);

$check(
    'Approved can be cancelled',
    BookingStatus::canTransition('approved', 'cancelled')
);

$check(
    'Rejected is terminal',
    BookingStatus::allowedNextStatuses('rejected') === []
);

$check(
    'Cancelled is terminal',
    BookingStatus::allowedNextStatuses('cancelled') === []
);

$check(
    'Approved cannot return to pending',
    !BookingStatus::canTransition('approved', 'pending')
);

$check(
    'Unknown status cannot transition',
    !BookingStatus::canTransition('unknown', 'cancelled')
);

$check(
    'Confirmed label maps to approved',
    BookingStatus::label('approved') === 'Confirmed'
);

if ($failures > 0) {
    exit(1);
}

echo 'All booking status tests passed.' . PHP_EOL;