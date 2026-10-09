<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'booking_service' => $projectRoot . '/app/Services/BookingService.php',
    'booking_repository' => $projectRoot . '/app/Repositories/BookingRepository.php',
    'transaction' => $projectRoot . '/app/Support/Transaction.php',
    'booking_policy' => $projectRoot . '/app/Policies/BookingPolicy.php',
    'schema' => $projectRoot . '/database/schema.sql',
];

$failures = 0;

/**
 * Assert a concurrency safety contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertConcurrencyContract(string $name, bool $condition): void
{
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";

        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}

foreach ($files as $name => $path) {
    assertConcurrencyContract(
        ucfirst(str_replace('_', ' ', $name)) . ' file exists.',
        is_file($path)
    );
}

if ($failures > 0) {
    exit(1);
}

$service = (string) file_get_contents($files['booking_service']);
$repository = (string) file_get_contents($files['booking_repository']);
$transaction = (string) file_get_contents($files['transaction']);
$policy = (string) file_get_contents($files['booking_policy']);
$schema = (string) file_get_contents($files['schema']);

/*
 * 14.21.1 Simultaneous booking.
 */
assertConcurrencyContract(
    'Booking creation executes inside a transaction.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->transaction->run\s*\(/',
        $service
    )
);

assertConcurrencyContract(
    'Resource and slot locks are acquired during booking creation.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->bookingRepository->lockResourceAndTimeSlot\s*\(/',
        $service
    )
);

/*
 * 14.21.2 Double-booking prevention.
 */
assertConcurrencyContract(
    'Repository checks for active booking conflicts.',
    str_contains($repository, 'function hasActiveConflict')
);

assertConcurrencyContract(
    'Booking creation checks conflicts before inserting.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->bookingRepository->hasActiveConflict\s*\([\s\S]*?\$this->bookingRepository->create\s*\(/',
        $service
    )
);

assertConcurrencyContract(
    'Database schema defines a uniqueness constraint or index for booking conflicts.',
    (bool) preg_match(
        '/CREATE\s+(?:UNIQUE\s+)?INDEX[\s\S]*?(?:ON\s+bookings|bookings)[\s\S]*?(?:resource_id|time_slot_id)/i',
        $schema
    )
    || (bool) preg_match(
        '/UNIQUE\s*\([^)]*(?:resource_id|time_slot_id)[^)]*\)/i',
        $schema
    )
);

/*
 * 14.21.3 Peak-limit race condition.
 */
assertConcurrencyContract(
    'Repository provides a weekly peak-booking count.',
    str_contains(
        $repository,
        'countActivePeakBookingsForUserInWeek'
    )
);

assertConcurrencyContract(
    'Booking policy contains peak-limit enforcement.',
    (bool) preg_match(
        '/peak|weekly|per.week|countActivePeakBookingsForUserInWeek|maximum.*booking|booking.*limit/i',
        $policy
    )
);

assertConcurrencyContract(
    'Booking service enforces policy within the booking transaction.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->transaction->run\s*\(\s*function[\s\S]*?\$this->policyEngine->enforce\s*\(/',
        $service
    )
);

assertConcurrencyContract(
    'Booking repository locks the user row for weekly limit serialization.',
    (bool) preg_match(
        '/function\s+lockUserForBooking\s*\([\s\S]*?FROM\s+users[\s\S]*?FOR\s+UPDATE/i',
        $repository
    )
);

assertConcurrencyContract(
    'Booking creation locks the user before resource and time-slot rows.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?lockUserForBooking\s*\([\s\S]*?\$this->bookingRepository->lockResourceAndTimeSlot\s*\(/',
        $service
    )
);

/*
 * 14.21.4 Transaction and lock verification.
 */
assertConcurrencyContract(
    'Transaction commits successful operations.',
    str_contains($transaction, 'commit')
);

assertConcurrencyContract(
    'Transaction rolls back failed operations.',
    str_contains($transaction, 'rollBack')
);

assertConcurrencyContract(
    'Repository locks existing bookings before updates.',
    str_contains($repository, 'function findByIdForUpdate')
);

assertConcurrencyContract(
    'Resource and slot locking is implemented in the repository.',
    str_contains($repository, 'function lockResourceAndTimeSlot')
);

assertConcurrencyContract(
    'Repository uses a row-level lock for existing bookings.',
    (bool) preg_match(
        '/SELECT[\s\S]*?FOR\s+UPDATE/i',
        $repository
    )
);

echo "\n";

if ($failures > 0) {
    echo "Booking concurrency contract tests failed: {$failures}\n";
    exit(1);
}

echo "Booking concurrency contract tests passed.\n";