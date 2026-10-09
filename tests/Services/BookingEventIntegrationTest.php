<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$servicePath = dirname(__DIR__, 2) . '/app/Services/BookingService.php';
$source = file_get_contents($servicePath);

if ($source === false) {
    fwrite(STDERR, "FAIL: Could not read BookingService.php.\n");
    exit(1);
}

$failures = 0;

/**
 * Assert a booking lifecycle event integration contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertBookingEventIntegration(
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

$cases = [
    'createBooking' => 'BookingCreated',
    'updateBooking' => 'BookingUpdated',
    'cancelBooking' => 'BookingCancelled',
];

foreach ($cases as $method => $eventClass) {
    $start = strpos($source, 'function ' . $method . '(');

    if ($start === false) {
        assertBookingEventIntegration(
            "{$method} method exists.",
            false
        );
        continue;
    }

    $nextMethod = strpos($source, "\n    public function ", $start + 1);
    $methodSource = substr(
        $source,
        $start,
        $nextMethod === false ? null : $nextMethod - $start
    );

    assertBookingEventIntegration(
        "{$method} schedules {$eventClass}.",
        str_contains($methodSource, 'new ' . $eventClass . '(')
        && str_contains($methodSource, '$this->dispatchAfterCommit(')
    );

    $eventCount = substr_count($methodSource, 'new ' . $eventClass . '(');

    assertBookingEventIntegration(
        "{$method} schedules {$eventClass} only once.",
        $eventCount === 1
    );
}

assertBookingEventIntegration(
    'Booking events use the transaction after-commit callback.',
    str_contains($source, '$this->transaction->afterCommit(')
    && str_contains($source, '$dispatcher->dispatch($event)')
);

echo "\n";

if ($failures > 0) {
    echo "Booking event integration tests failed: {$failures}\n";
    exit(1);
}

echo "All booking event integration tests passed.\n";