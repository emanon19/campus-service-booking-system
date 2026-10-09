<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'service' => $projectRoot . '/app/Services/BookingService.php',
    'validator' => $projectRoot . '/app/Validators/BookingValidator.php',
    'status' => $projectRoot . '/app/Support/BookingStatus.php',
];

$failures = 0;

/**
 * Assert a booking-service contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertBookingContract(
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
    assertBookingContract(
        ucfirst($name) . ' file exists.',
        is_file($path)
    );
}

if ($failures > 0) {
    exit(1);
}

$service = (string) file_get_contents($files['service']);
$validator = (string) file_get_contents($files['validator']);
$status = (string) file_get_contents($files['status']);

/*
 * 14.19.1 Create success.
 */
assertBookingContract(
    'Create validates input before processing.',
    str_contains($service, '$this->validator->validateCreate($data)')
);

assertBookingContract(
    'Create constructs a pending booking.',
    (bool) preg_match(
        '/new Booking\([\s\S]*?status:\s*\'pending\'/',
        $service
    )
);

assertBookingContract(
    'Create persists and returns the created booking.',
    str_contains($service, '$this->bookingRepository->create(')
    && str_contains($service, "'Booking created successfully.'")
);

/*
 * 14.19.2 Create validation failure.
 */
assertBookingContract(
    'Create validation rejects invalid input through the validator.',
    str_contains($validator, 'validateCreate')
    && str_contains($service, '$this->validator->validateCreate($data)')
);

/*
 * 14.19.3 Resource not found.
 */
assertBookingContract(
    'Create handles a missing resource.',
    str_contains($service, "'INVALID_RESOURCE'")
    && (bool) preg_match(
        '/\$resource\s*===\s*null[\s\S]{0,250}INVALID_RESOURCE/',
        $service
    )
);

/*
 * 14.19.4 Slot unavailable.
 */
assertBookingContract(
    'Create rejects inactive time slots.',
    str_contains($service, "'TIME_SLOT_INACTIVE'")
    && str_contains($service, '$timeSlot->isActive()')
);

assertBookingContract(
    'Create rejects a time slot on a different date.',
    str_contains(
        $service,
        '$timeSlot->getSlotDate() !== $bookingDate'
    )
);

assertBookingContract(
    'Create rejects active booking conflicts.',
    str_contains($service, "'BOOKING_CONFLICT'")
    && str_contains(
        $service,
        '$this->bookingRepository->hasActiveConflict('
    )
);

/*
 * 14.19.5 Policy violation.
 */
assertBookingContract(
    'Create enforces the booking policy.',
    (bool) preg_match(
        '/createBooking[\s\S]*?\$this->policyEngine->enforce\(/',
        $service
    )
);

/*
 * 14.19.6 Update.
 */
assertBookingContract(
    'Update validates input.',
    str_contains($service, '$this->validator->validateUpdate($data)')
);

assertBookingContract(
    'Update locks and retrieves the existing booking.',
    str_contains(
        $service,
        '$this->bookingRepository->findByIdForUpdate('
    )
);

assertBookingContract(
    'Update persists changes and returns the updated booking.',
    str_contains($service, '$this->bookingRepository->update($existing)')
    && str_contains($service, "'Booking updated successfully.'")
);

/*
 * 14.19.7 Cancel.
 */
assertBookingContract(
    'Cancel validates input.',
    str_contains($service, '$this->validator->validateCancel($data)')
);

assertBookingContract(
    'Cancel persists cancellation and its timestamp.',
    str_contains($service, '$this->bookingRepository->cancel(')
    && str_contains($service, "'BOOKING_CANCELLATION_FAILED'")
);

/*
 * 14.19.8 Ownership and authorization.
 */
assertBookingContract(
    'Update enforces booking authorization.',
    (bool) preg_match(
        '/updateBooking[\s\S]*?\$this->policyEngine->enforce\(/',
        $service
    )
);

assertBookingContract(
    'Cancel enforces booking authorization.',
    (bool) preg_match(
        '/cancelBooking[\s\S]*?\$this->policyEngine->enforce\(/',
        $service
    )
);

assertBookingContract(
    'Authorization receives the booking owner ID.',
    str_contains($service, "'owner_id' => \$existing->getUserId()")
    && str_contains($service, "'owner_id' => \$booking->getUserId()")
);

/*
 * 14.19.9 Status transitions.
 */
assertBookingContract(
    'Cancellation uses the centralized status transition rules.',
    str_contains(
        $service,
        'BookingStatus::canTransition('
    )
);

assertBookingContract(
    'Pending bookings may transition to approved.',
    str_contains(
        $status,
        "self::PENDING => ["
    )
    && str_contains($status, 'self::CONFIRMED')
);

assertBookingContract(
    'Pending bookings may transition to rejected.',
    (bool) preg_match(
        '/self::PENDING\s*=>\s*\[[^\]]*self::REJECTED/s',
        $status
    )
);

assertBookingContract(
    'Rejected bookings have no outgoing transitions.',
    (bool) preg_match(
        '/self::REJECTED\s*=>\s*\[\s*\]/',
        $status
    )
);

assertBookingContract(
    'Cancelled bookings have no outgoing transitions.',
    (bool) preg_match(
        '/self::CANCELLED\s*=>\s*\[\s*\]/',
        $status
    )
);

echo "\n";

if ($failures > 0) {
    echo "Booking service contract tests failed: {$failures}\n";
    exit(1);
}

echo "Booking service contract tests passed.\n";