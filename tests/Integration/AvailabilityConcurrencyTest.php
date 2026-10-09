<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'availability_service' => $projectRoot . '/app/Services/AvailabilityService.php',
    'availability_repository' => $projectRoot . '/app/Repositories/AvailabilityRepository.php',
    'booking_service' => $projectRoot . '/app/Services/BookingService.php',
    'booking_repository' => $projectRoot . '/app/Repositories/BookingRepository.php',
    'time_slot_repository' => $projectRoot . '/app/Repositories/TimeSlotRepository.php',
    'transaction' => $projectRoot . '/app/Support/Transaction.php',
    'schema' => $projectRoot . '/database/schema.sql',
];

$failures = 0;

/**
 * Assert a concurrency consistency contract.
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

foreach ($files as $name => $path) {
    assertContract(
        ucfirst(str_replace('_', ' ', $name)) . ' exists.',
        is_file($path)
    );
}

if ($failures > 0) {
    exit(1);
}

$sources = [];

foreach ($files as $name => $path) {
    $sources[$name] = (string) file_get_contents($path);
}

/*
 * Availability is advisory and must not own the booking transaction.
 */
assertContract(
    'Availability service does not start a transaction.',
    !preg_match(
        '/\b(beginTransaction|commit|rollBack)\s*\(/i',
        $sources['availability_service']
    )
);

assertContract(
    'Availability service does not create bookings.',
    !preg_match(
        '/\bINSERT\s+INTO\s+bookings\b/i',
        $sources['availability_service']
    )
);

/*
 * Availability must observe the same active-booking definition
 * used by the booking system.
 */
assertContract(
    'Availability repository checks active bookings.',
    str_contains(
        $sources['availability_repository'],
        'status IN'
    )
);

assertContract(
    'Availability repository checks pending bookings.',
    str_contains(
        $sources['availability_repository'],
        'pending'
    )
);

assertContract(
    'Availability repository checks approved bookings.',
    str_contains(
        $sources['availability_repository'],
        'approved'
    )
);

/*
 * Transaction ownership is verified at the transaction abstraction
 * rather than assuming the service calls PDO directly.
 */
assertContract(
    'Transaction abstraction supports begin.',
    (bool) preg_match(
        '/\bbeginTransaction\b|\bbegin\s*\(/i',
        $sources['transaction']
    )
);

assertContract(
    'Transaction abstraction supports commit.',
    (bool) preg_match(
        '/\bcommit\s*\(/i',
        $sources['transaction']
    )
);

assertContract(
    'Transaction abstraction supports rollback.',
    (bool) preg_match(
        '/\brollBack\s*\(|\brollback\s*\(/i',
        $sources['transaction']
    )
);

/*
 * PostgreSQL remains the final authority for concurrent inserts.
 */
assertContract(
    'Database has an active-booking uniqueness constraint.',
    (bool) preg_match(
        '/CREATE\s+UNIQUE\s+INDEX\s+uq_bookings_active_resource_slot/i',
        $sources['schema']
    )
);

assertContract(
    'Active-booking uniqueness covers resource and time slot.',
    (bool) preg_match(
        '/uq_bookings_active_resource_slot[\s\S]*?resource_id\s*,\s*time_slot_id/i',
        $sources['schema']
    )
);

assertContract(
    'Active-booking uniqueness applies only to pending and approved bookings.',
    (bool) preg_match(
        '/uq_bookings_active_resource_slot[\s\S]*?status\s+IN\s*\(\s*[\'"]pending[\'"]\s*,\s*[\'"]approved[\'"]\s*\)/i',
        $sources['schema']
    )
);

echo "\n";

if ($failures > 0) {
    echo "Availability concurrency tests failed: {$failures}\n";
    exit(1);
}

echo "All Availability concurrency tests passed.\n";