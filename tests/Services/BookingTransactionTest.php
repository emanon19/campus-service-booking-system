<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'transaction' => $projectRoot . '/app/Support/Transaction.php',
    'booking_service' => $projectRoot . '/app/Services/BookingService.php',
    'booking_repository' => $projectRoot . '/app/Repositories/BookingRepository.php',
];

$failures = 0;

/**
 * Assert a transaction contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertTransactionContract(string $name, bool $condition): void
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
    assertTransactionContract(
        ucfirst(str_replace('_', ' ', $name)) . ' file exists.',
        is_file($path)
    );
}

if ($failures > 0) {
    exit(1);
}

$transaction = (string) file_get_contents($files['transaction']);
$service = (string) file_get_contents($files['booking_service']);
$repository = (string) file_get_contents($files['booking_repository']);

/*
 * 14.20.1 Commit.
 */
assertTransactionContract(
    'Transaction starts a database transaction.',
    str_contains($transaction, 'beginTransaction')
);

assertTransactionContract(
    'Transaction commits successful operations.',
    str_contains($transaction, 'commit')
);

/*
 * 14.20.2 Rollback.
 */
assertTransactionContract(
    'Transaction rolls back failed operations.',
    str_contains($transaction, 'rollBack')
);

assertTransactionContract(
    'Transaction checks for an active transaction before rollback.',
    str_contains($transaction, 'inTransaction')
);

/*
 * Nested transaction support.
 */
assertTransactionContract(
    'Transaction supports savepoints for nested operations.',
    str_contains(strtoupper($transaction), 'SAVEPOINT')
);

assertTransactionContract(
    'Transaction can roll back to a savepoint.',
    (bool) preg_match(
        '/ROLLBACK\s+TO(?:\s+SAVEPOINT)?/i',
        $transaction
    )
);

/*
 * 14.20.3 Failure during booking.
 */
assertTransactionContract(
    'Booking creation executes inside a transaction.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->transaction->run\s*\(/',
        $service
    )
);

assertTransactionContract(
    'Booking persistence occurs within the transactional callback.',
    (bool) preg_match(
        '/\$this->transaction->run\s*\([\s\S]*?\$this->bookingRepository->create\s*\(/',
        $service
    )
);

assertTransactionContract(
    'Booking creation checks for resource and slot conflicts before persistence.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->bookingRepository->hasActiveConflict\s*\([\s\S]*?\$this->bookingRepository->create\s*\(/',
        $service
    )
);

/*
 * 14.20.4 Locked resource and slot behavior.
 */
assertTransactionContract(
    'Booking repository provides resource and slot locking.',
    str_contains(
        $repository,
        'function lockResourceAndTimeSlot'
    )
);

assertTransactionContract(
    'Booking creation locks the resource and slot before checking availability.',
    (bool) preg_match(
        '/createBooking\s*\([\s\S]*?\$this->bookingRepository->lockResourceAndTimeSlot\s*\([\s\S]*?\$this->bookingRepository->hasActiveConflict\s*\(/',
        $service
    )
);

assertTransactionContract(
    'Booking update locks the existing booking before modifying it.',
    (bool) preg_match(
        '/updateBooking\s*\([\s\S]*?\$this->bookingRepository->findByIdForUpdate\s*\(/',
        $service
    )
);

echo "\n";

if ($failures > 0) {
    echo "Transaction contract tests failed: {$failures}\n";
    exit(1);
}

echo "Transaction contract tests passed.\n";