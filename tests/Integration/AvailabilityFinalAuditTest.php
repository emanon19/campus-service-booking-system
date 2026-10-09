<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'service' => $projectRoot . '/app/Services/AvailabilityService.php',
    'repository' => $projectRoot . '/app/Repositories/AvailabilityRepository.php',
    'validator' => $projectRoot . '/app/Validators/AvailabilityValidator.php',
    'controller' => $projectRoot . '/app/Controllers/AvailabilityController.php',
    'route' => $projectRoot . '/routes/api.php',
    'client' => $projectRoot . '/public/assets/js/pages/bookings/availability.js',
    'page' => $projectRoot . '/public/assets/js/pages/bookings/bookings.js',
    'date_test' => $projectRoot . '/tests/Assets/BookingDateSelectionTest.php',
    'slot_test' => $projectRoot . '/tests/Assets/BookingSlotSelectionTest.php',
    'feedback_test' => $projectRoot . '/tests/Assets/BookingAvailabilityFeedbackTest.php',
    'integration_test' => $projectRoot . '/tests/Integration/AvailabilityIntegrationTest.php',
    'concurrency_test' => $projectRoot . '/tests/Integration/AvailabilityConcurrencyTest.php',
];

$failures = 0;

/**
 * Assert a Phase 13 contract.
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
 * Backend availability contract.
 */
assertContract(
    'Service validates availability input.',
    str_contains(
        $sources['service'],
        '$this->validator->validate($data)'
    )
);

assertContract(
    'Service uses availability repository.',
    str_contains(
        $sources['service'],
        '$this->availabilityRepository->hasActiveBooking'
    )
);

assertContract(
    'Service checks resource state.',
    str_contains(
        $sources['service'],
        'RESOURCE_INACTIVE'
    )
);

assertContract(
    'Service checks time-slot state.',
    str_contains(
        $sources['service'],
        'TIME_SLOT_INACTIVE'
    )
);

assertContract(
    'Service checks booking date against time slot.',
    str_contains(
        $sources['service'],
        '$timeSlot->getSlotDate() !== $bookingDate'
    )
);

assertContract(
    'Service returns AVAILABLE result.',
    str_contains(
        $sources['service'],
        "'status' => 'AVAILABLE'"
    )
);

assertContract(
    'Service returns BOOKING_CONFLICT result.',
    str_contains(
        $sources['service'],
        'BOOKING_CONFLICT'
    )
);

/*
 * Availability must remain read-only.
 */
assertContract(
    'Service does not insert bookings.',
    !preg_match(
        '/\bINSERT\s+INTO\s+bookings\b/i',
        $sources['service']
    )
);

assertContract(
    'Service does not update bookings.',
    !preg_match(
        '/\bUPDATE\s+bookings\b/i',
        $sources['service']
    )
);

assertContract(
    'Service does not delete bookings.',
    !preg_match(
        '/\bDELETE\s+FROM\s+bookings\b/i',
        $sources['service']
    )
);

assertContract(
    'Service does not own a transaction.',
    !preg_match(
        '/\b(beginTransaction|commit|rollBack)\s*\(/i',
        $sources['service']
    )
);

/*
 * Repository contract.
 */
assertContract(
    'Repository checks pending bookings.',
    str_contains(
        $sources['repository'],
        'pending'
    )
);

assertContract(
    'Repository checks approved bookings.',
    str_contains(
        $sources['repository'],
        'approved'
    )
);

assertContract(
    'Repository checks resource ID.',
    str_contains(
        $sources['repository'],
        'resource_id = :resource_id'
    )
);

assertContract(
    'Repository checks time-slot ID.',
    str_contains(
        $sources['repository'],
        'time_slot_id = :time_slot_id'
    )
);

/*
 * Validation contract.
 */
assertContract(
    'Validator requires resource ID.',
    str_contains(
        $sources['validator'],
        "'resource_id'"
    )
);

assertContract(
    'Validator requires time-slot ID.',
    str_contains(
        $sources['validator'],
        "'time_slot_id'"
    )
);

assertContract(
    'Validator requires booking date.',
    str_contains(
        $sources['validator'],
        "'booking_date'"
    )
);

assertContract(
    'Validator enforces YYYY-MM-DD dates.',
    str_contains(
        $sources['validator'],
        'Y-m-d'
    )
);

/*
 * Controller/API contract.
 */
assertContract(
    'Controller reads resource ID from query.',
    str_contains(
        $sources['controller'],
        '$request->query(\'resource_id\')'
    )
);

assertContract(
    'Controller reads time-slot ID from query.',
    str_contains(
        $sources['controller'],
        '$request->query(\'time_slot_id\')'
    )
);

assertContract(
    'Controller reads booking date from query.',
    str_contains(
        $sources['controller'],
        '$request->query(\'booking_date\')'
    )
);

assertContract(
    'Controller gets user ID from session.',
    str_contains(
        $sources['controller'],
        'Session::get(\'auth.user_id\')'
    )
);

assertContract(
    'Controller delegates to availability service.',
    str_contains(
        $sources['controller'],
        '$this->availabilityService->execute($input)'
    )
);

assertContract(
    'Client uses GET availability endpoint.',
    str_contains(
        $sources['client'],
        'App.Core.Ajax.get'
    )
    && str_contains(
        $sources['client'],
        '/api/availability'
    )
);

assertContract(
    'Client sends resource ID.',
    str_contains(
        $sources['client'],
        'resource_id'
    )
);

assertContract(
    'Client sends time-slot ID.',
    str_contains(
        $sources['client'],
        'time_slot_id'
    )
);

assertContract(
    'Client sends booking date.',
    str_contains(
        $sources['client'],
        'booking_date'
    )
);

/*
 * Routing contract.
 */
assertContract(
    'Availability route is registered.',
    str_contains(
        $sources['route'],
        "'/api/availability'"
    )
);

assertContract(
    'Availability route uses GET.',
    str_contains(
        $sources['route'],
        '$router->get('
    )
);

assertContract(
    'Availability route uses authentication middleware.',
    str_contains(
        $sources['route'],
        '[$authMiddleware]'
    )
);

assertContract(
    'Availability route does not use CSRF middleware.',
    !preg_match(
        '/api\/availability[\s\S]{0,300}CsrfMiddleware/i',
        $sources['route']
    )
);

/*
 * Frontend booking flow contract.
 */
assertContract(
    'Booking page supports date selection.',
    str_contains(
        $sources['page'],
        'bookingDate'
    )
);

assertContract(
    'Booking page supports time-slot selection.',
    str_contains(
        $sources['page'],
        'timeSlotId'
    )
);

assertContract(
    'Booking page loads time slots.',
    str_contains(
        $sources['page'],
        'TimeSlots.Api.list'
    )
);

assertContract(
    'Booking page checks availability.',
    str_contains(
        $sources['page'],
        'Availability.check'
    )
);

assertContract(
    'Booking page handles available status.',
    str_contains(
        $sources['page'],
        'AVAILABLE'
    )
);

assertContract(
    'Booking page handles booked status.',
    str_contains(
        $sources['page'],
        'BOOKED'
    )
);

assertContract(
    'Booking page handles inactive resource status.',
    str_contains(
        $sources['page'],
        'RESOURCE_INACTIVE'
    )
);

assertContract(
    'Booking page handles inactive time-slot status.',
    str_contains(
        $sources['page'],
        'TIME_SLOT_INACTIVE'
    )
);

assertContract(
    'Booking page does not create bookings.',
    !preg_match(
        '/\/api\/bookings|\.post\s*\(|createBooking|create\s*\(/i',
        $sources['page']
    )
);

/*
 * Required Phase 13 tests remain present.
 */
assertContract(
    'Date-selection test exists.',
    is_file($files['date_test'])
);

assertContract(
    'Slot-selection test exists.',
    is_file($files['slot_test'])
);

assertContract(
    'Availability feedback test exists.',
    is_file($files['feedback_test'])
);

assertContract(
    'Availability integration test exists.',
    is_file($files['integration_test'])
);

assertContract(
    'Availability concurrency test exists.',
    is_file($files['concurrency_test'])
);

echo "\n";

if ($failures > 0) {
    echo "Phase 13 final audit failed: {$failures}\n";
    exit(1);
}

echo "Phase 13 final audit passed.\n";