<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Models\Booking;
use DateTimeImmutable;
use InvalidArgumentException;

$failures = 0;

/**
 * Assert a booking event contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertBookingEventContract(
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

$occurredAt = new DateTimeImmutable('2026-10-09T10:15:30.123456+07:00');

$booking = new Booking(
    12,
    4,
    8,
    15,
    'Study session',
    'pending',
    '2026-10-09 09:00:00',
    '2026-10-09 09:00:00'
);

$created = new BookingCreated($booking, $occurredAt);
$createdPayload = $created->payload();

assertBookingEventContract(
    'Created event implements the expected payload contract.',
    $createdPayload['booking_id'] === 12
    && $createdPayload['booking']['id'] === 12
    && $createdPayload['booking']['purpose'] === 'Study session'
    && $createdPayload['occurred_at'] === '2026-10-09T10:15:30.123456+07:00'
);

$booking->setPurpose('Changed after event construction');

assertBookingEventContract(
    'Created event retains an immutable booking snapshot.',
    $created->payload()['booking']['purpose'] === 'Study session'
);

$before = new Booking(
    12,
    4,
    8,
    15,
    'Study session',
    'pending',
    '2026-10-09 09:00:00',
    '2026-10-09 09:00:00'
);

$after = new Booking(
    12,
    4,
    8,
    16,
    'Study session moved',
    'pending',
    '2026-10-09 09:00:00',
    '2026-10-09 10:00:00'
);

$updated = new BookingUpdated($before, $after, $occurredAt);
$updatedPayload = $updated->payload();

assertBookingEventContract(
    'Updated event contains matching ID and before/after snapshots.',
    $updatedPayload['booking_id'] === 12
    && $updatedPayload['before']['time_slot_id'] === 15
    && $updatedPayload['after']['time_slot_id'] === 16
    && $updatedPayload['before']['purpose'] === 'Study session'
    && $updatedPayload['after']['purpose'] === 'Study session moved'
    && $updatedPayload['occurred_at'] === '2026-10-09T10:15:30.123456+07:00'
);

$cancelledBooking = new Booking(
    12,
    4,
    8,
    15,
    'Study session',
    'cancelled',
    '2026-10-09 09:00:00',
    '2026-10-09 10:15:30',
    '2026-10-09 10:15:30'
);

$cancelled = new BookingCancelled($cancelledBooking, $occurredAt);
$cancelledPayload = $cancelled->payload();

assertBookingEventContract(
    'Cancelled event contains the cancelled booking snapshot.',
    $cancelledPayload['booking_id'] === 12
    && $cancelledPayload['booking']['status'] === 'cancelled'
    && $cancelledPayload['booking']['cancelled_at'] === '2026-10-09 10:15:30'
    && $cancelledPayload['occurred_at'] === '2026-10-09T10:15:30.123456+07:00'
);

$invalidCreatedRejected = false;

try {
    new BookingCreated(
        new Booking(null, 4, 8, 15, 'Unpersisted booking')
    );
} catch (InvalidArgumentException) {
    $invalidCreatedRejected = true;
}

assertBookingEventContract(
    'Created event rejects an unpersisted booking.',
    $invalidCreatedRejected
);

$invalidUpdateRejected = false;

try {
    new BookingUpdated(
        $before,
        new Booking(13, 4, 8, 16, 'Different booking')
    );
} catch (InvalidArgumentException) {
    $invalidUpdateRejected = true;
}

assertBookingEventContract(
    'Updated event rejects mismatched booking IDs.',
    $invalidUpdateRejected
);

$invalidCancellationRejected = false;

try {
    new BookingCancelled($before);
} catch (InvalidArgumentException) {
    $invalidCancellationRejected = true;
}

assertBookingEventContract(
    'Cancelled event rejects a booking that is not cancelled.',
    $invalidCancellationRejected
);

if ($failures > 0) {
    echo "\nBooking event tests failed: {$failures}\n";
    exit(1);
}

echo "\nAll booking event tests passed.\n";