<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Models\Booking;

$failures = 0;

/**
 * Assert a booking event contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertBookingEvent(string $name, bool $condition): void
{
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";
        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}

$occurredAt = new DateTimeImmutable(
    '2026-10-09T10:30:00.123456+07:00'
);

$before = new Booking(
    id: 42,
    userId: 7,
    resourceId: 10,
    timeSlotId: 20,
    purpose: 'Original purpose',
    status: 'pending',
    createdAt: '2026-10-01 08:00:00',
    updatedAt: '2026-10-01 08:00:00'
);

$after = new Booking(
    id: 42,
    userId: 7,
    resourceId: 11,
    timeSlotId: 21,
    purpose: 'Updated purpose',
    status: 'pending',
    createdAt: '2026-10-01 08:00:00',
    updatedAt: '2026-10-09 10:30:00'
);

$cancelled = new Booking(
    id: 42,
    userId: 7,
    resourceId: 10,
    timeSlotId: 20,
    purpose: 'Original purpose',
    status: 'cancelled',
    createdAt: '2026-10-01 08:00:00',
    updatedAt: '2026-10-09 10:30:00',
    cancelledAt: '2026-10-09 10:30:00'
);

$expectedOccurredAt = '2026-10-09T10:30:00.123456+07:00';

$createdEvent = new BookingCreated($before, $occurredAt);
$createdPayload = $createdEvent->payload();

assertBookingEvent(
    'Created event contains the persisted booking ID.',
    $createdPayload['booking_id'] === 42
);

assertBookingEvent(
    'Created event contains the booking snapshot.',
    $createdPayload['booking'] === $before->toArray()
);

assertBookingEvent(
    'Created event contains the occurrence timestamp.',
    $createdPayload['occurred_at'] === $expectedOccurredAt
);

$updatedEvent = new BookingUpdated($before, $after, $occurredAt);
$updatedPayload = $updatedEvent->payload();

assertBookingEvent(
    'Updated event contains the booking ID.',
    $updatedPayload['booking_id'] === 42
);

assertBookingEvent(
    'Updated event preserves the before snapshot.',
    $updatedPayload['before'] === $before->toArray()
);

assertBookingEvent(
    'Updated event contains the after snapshot.',
    $updatedPayload['after'] === $after->toArray()
);

assertBookingEvent(
    'Updated event snapshots show the change.',
    $updatedPayload['before']['resource_id'] === 10
    && $updatedPayload['after']['resource_id'] === 11
    && $updatedPayload['before']['purpose'] !== $updatedPayload['after']['purpose']
);

assertBookingEvent(
    'Updated event contains the occurrence timestamp.',
    $updatedPayload['occurred_at'] === $expectedOccurredAt
);

$cancelledEvent = new BookingCancelled($cancelled, $occurredAt);
$cancelledPayload = $cancelledEvent->payload();

assertBookingEvent(
    'Cancelled event contains the booking ID.',
    $cancelledPayload['booking_id'] === 42
);

assertBookingEvent(
    'Cancelled event contains the cancelled booking snapshot.',
    $cancelledPayload['booking']['status'] === 'cancelled'
    && $cancelledPayload['booking']['cancelled_at'] === '2026-10-09 10:30:00'
);

assertBookingEvent(
    'Cancelled event contains the occurrence timestamp.',
    $cancelledPayload['occurred_at'] === $expectedOccurredAt
);

$createdPayload['booking']['purpose'] = 'Mutated payload';

assertBookingEvent(
    'Changing a returned payload does not change the stored event snapshot.',
    $createdEvent->payload()['booking']['purpose'] === 'Original purpose'
);

echo "\n";

if ($failures > 0) {
    echo "Booking event tests failed: {$failures}\n";
    exit(1);
}

echo "All booking event tests passed.\n";