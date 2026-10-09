<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Events\Event;
use App\Models\Booking;
use App\Observers\BookingObserver;

$failures = 0;

/**
 * Assert a booking observer contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertBookingObserver(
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

$observer = new BookingObserver();

$before = new Booking(
    id: 1,
    userId: 10,
    resourceId: 20,
    timeSlotId: 30,
    purpose: 'Original purpose',
    status: 'pending'
);

$after = new Booking(
    id: 1,
    userId: 10,
    resourceId: 21,
    timeSlotId: 31,
    purpose: 'Updated purpose',
    status: 'pending'
);

$cancelled = new Booking(
    id: 1,
    userId: 10,
    resourceId: 20,
    timeSlotId: 30,
    purpose: 'Cancelled booking',
    status: 'cancelled'
);

$cases = [
    'booking-created event' => new BookingCreated($before),
    'booking-updated event' => new BookingUpdated($before, $after),
    'booking-cancelled event' => new BookingCancelled($cancelled),
];

foreach ($cases as $name => $event) {
    try {
        $observer->handle($event);
        assertBookingObserver(
            'Observer handles ' . $name . '.',
            true
        );
    } catch (\Throwable $exception) {
        assertBookingObserver(
            'Observer handles ' . $name . '.',
            false
        );
    }
}

$unsupportedEvent = new class implements Event {
    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [];
    }
};

try {
    $observer->handle($unsupportedEvent);

    assertBookingObserver(
        'Observer rejects unsupported event types.',
        false
    );
} catch (InvalidArgumentException) {
    assertBookingObserver(
        'Observer rejects unsupported event types.',
        true
    );
}

echo "\n";

if ($failures > 0) {
    echo "Booking observer tests failed: {$failures}\n";
    exit(1);
}

echo "All booking observer tests passed.\n";