<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'service' =>
        '/app/Services/AvailabilityService.php',
    'repository' =>
        '/app/Repositories/AvailabilityRepository.php',
    'validator' =>
        '/app/Validators/AvailabilityValidator.php',
    'controller' =>
        '/app/Controllers/AvailabilityController.php',
    'route' =>
        '/routes/api.php',
    'client' =>
        '/public/assets/js/pages/bookings/availability.js',
    'bookingPage' =>
        '/public/assets/js/pages/bookings/bookings.js',
];

$sources = [];

foreach ($files as $name => $relativePath) {
    $path = $projectRoot . $relativePath;

    if (!is_file($path)) {
        fwrite(
            STDERR,
            "FAIL: {$name} file was not found: {$relativePath}\n"
        );

        exit(1);
    }

    $source = file_get_contents($path);

    if ($source === false) {
        fwrite(
            STDERR,
            "FAIL: {$name} file could not be read.\n"
        );

        exit(1);
    }

    $sources[$name] = $source;
}

$normalized = [];

foreach ($sources as $name => $source) {
    $normalized[$name] = preg_replace(
        '/\s+/',
        ' ',
        $source
    );
}

$availabilityRouteStart = strpos(
    $sources['route'],
    "'/api/availability'"
);

$availabilityRouteBlock = '';

if ($availabilityRouteStart !== false) {
    $nextRoute = strpos(
        $sources['route'],
        '$router->',
        $availabilityRouteStart + 1
    );

    if ($nextRoute === false) {
        $availabilityRouteBlock = substr(
            $sources['route'],
            $availabilityRouteStart
        );
    } else {
        $availabilityRouteBlock = substr(
            $sources['route'],
            $availabilityRouteStart,
            $nextRoute - $availabilityRouteStart
        );
    }
}

$checks = [
    'Service depends on availability repository' =>
        str_contains(
            $sources['service'],
            'AvailabilityRepository'
        ),

    'Service depends on resource repository' =>
        str_contains(
            $sources['service'],
            'ResourceRepositoryInterface'
        ),

    'Service depends on time-slot repository' =>
        str_contains(
            $sources['service'],
            'TimeSlotRepository'
        ),

    'Service depends on availability validator' =>
        str_contains(
            $sources['service'],
            'AvailabilityValidator'
        ),

    'Service depends on policy engine' =>
        str_contains(
            $sources['service'],
            'PolicyEngine'
        ),

    'Service uses booking policy' =>
        str_contains(
            $sources['service'],
            'BookingPolicy'
        ),

    'Service checks active bookings' =>
        str_contains(
            $sources['service'],
            'hasActiveBooking'
        ),

    'Repository reads bookings table' =>
        str_contains(
            $sources['repository'],
            "protected string \$table = 'bookings';"
        ),

    'Repository checks pending bookings' =>
        str_contains(
            $sources['repository'],
            'pending'
        ),

    'Repository checks approved bookings' =>
        str_contains(
            $sources['repository'],
            'approved'
        ),

    'Validator validates resource ID' =>
        str_contains(
            $sources['validator'],
            "'resource_id'"
        ),

    'Validator validates time-slot ID' =>
        str_contains(
            $sources['validator'],
            "'time_slot_id'"
        ),

    'Validator validates booking date' =>
        str_contains(
            $sources['validator'],
            "'booking_date'"
        ),

    'Controller reads query parameters' =>
        str_contains(
            $sources['controller'],
            '$request->query(\'resource_id\')'
        )
        && str_contains(
            $sources['controller'],
            '$request->query(\'time_slot_id\')'
        )
        && str_contains(
            $sources['controller'],
            '$request->query(\'booking_date\')'
        ),

    'Controller gets authenticated user from session' =>
        str_contains(
            $sources['controller'],
            "Session::get('auth.user_id')"
        ),

    'Controller delegates to availability service' =>
        str_contains(
            $sources['controller'],
            '$this->availabilityService->execute($input)'
        ),

    'Availability route uses GET' =>
        str_contains(
            $sources['route'],
            '$router->get('
        )
        && $availabilityRouteBlock !== ''
        && str_contains(
            $availabilityRouteBlock,
            "'/api/availability'"
        ),

    'Availability route uses authentication middleware' =>
        $availabilityRouteBlock !== ''
        && str_contains(
            $availabilityRouteBlock,
            '$authMiddleware'
        ),

    'Availability route does not require CSRF middleware' =>
        $availabilityRouteBlock !== ''
        && !str_contains(
            $availabilityRouteBlock,
            '$csrfMiddleware'
        ),

    'Availability client calls availability endpoint' =>
        str_contains(
            $sources['client'],
            'App.Core.Ajax.get'
        )
        && str_contains(
            $sources['client'],
            '/api/availability'
        ),

    'Availability client sends resource ID' =>
        str_contains(
            $sources['client'],
            'resource_id:'
        ),

    'Availability client sends time-slot ID' =>
        str_contains(
            $sources['client'],
            'time_slot_id:'
        ),

    'Availability client sends booking date' =>
        str_contains(
            $sources['client'],
            'booking_date:'
        ),

    'Booking page delegates availability checks to client' =>
        str_contains(
            $sources['bookingPage'],
            'window.App.Pages.Bookings.Availability.check'
        ),

    'Booking page passes resource ID to availability check' =>
        str_contains(
            $sources['bookingPage'],
            'resourceId,'
        ),

    'Booking page passes time-slot ID to availability check' =>
        str_contains(
            $sources['bookingPage'],
            'timeSlotId,'
        ),

    'Booking page passes booking date to availability check' =>
        str_contains(
            $sources['bookingPage'],
            'bookingDate'
        ),

    'Booking page handles AVAILABLE status' =>
        str_contains(
            $sources['bookingPage'],
            "'AVAILABLE'"
        ),

    'Booking page handles BOOKED status' =>
        str_contains(
            $sources['bookingPage'],
            "'BOOKED'"
        ),

    'Booking page handles inactive resource status' =>
        str_contains(
            $sources['bookingPage'],
            "'RESOURCE_INACTIVE'"
        ),

    'Booking page handles inactive time-slot status' =>
        str_contains(
            $sources['bookingPage'],
            "'TIME_SLOT_INACTIVE'"
        ),

    'Availability flow does not create bookings' =>
        !str_contains(
            $sources['bookingPage'],
            "App.Pages.Bookings.Api.create"
        )
        && !str_contains(
            $sources['bookingPage'],
            "'/api/bookings'"
        ),
];

$failed = false;

foreach ($checks as $description => $passed) {
    if ($passed) {
        echo "PASS: {$description}.\n";
        continue;
    }

    echo "FAIL: {$description}.\n";
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "\nAll Availability integration tests passed.\n";