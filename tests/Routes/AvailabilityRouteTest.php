<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

require_once $root . '/vendor/autoload.php';

$routesFile = $root . '/routes/api.php';

if (!is_file($routesFile)) {
    throw new RuntimeException(
        'API routes file was not found.'
    );
}

$source = file_get_contents($routesFile);

if ($source === false) {
    throw new RuntimeException(
        'Could not read API routes file.'
    );
}

/**
 * Assert that a condition is true.
 *
 * @param bool $condition Assertion condition.
 * @param string $message Failure message.
 */
function assertRouteTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo 'PASS: ' . $message . PHP_EOL;
}

assertRouteTrue(
    str_contains(
        $source,
        'use App\Controllers\AvailabilityController;'
    ),
    'AvailabilityController is imported.'
);

assertRouteTrue(
    str_contains(
        $source,
        'AvailabilityController $availabilityController'
    ),
    'AvailabilityController is included in the route registrar.'
);

assertRouteTrue(
    str_contains(
        $source,
        "'/api/availability'"
    ),
    'Availability route is registered.'
);

assertRouteTrue(
    str_contains(
        $source,
        '[$availabilityController, \'check\']'
    ),
    'Availability route points to the check action.'
);

assertRouteTrue(
    str_contains(
        $source,
        '[$authMiddleware]'
    ),
    'Availability route uses authentication middleware.'
);

$availabilityRoutePosition = strpos(
    $source,
    "'/api/availability'"
);

assertRouteTrue(
    $availabilityRoutePosition !== false,
    'Availability route definition can be located.'
);

$routeBlock = substr(
    $source,
    $availabilityRoutePosition,
    150
);

assertRouteTrue(
    $routeBlock !== false
    && !str_contains(
        $routeBlock,
        '$csrfMiddleware'
    ),
    'Availability GET route does not require CSRF middleware.'
);

echo PHP_EOL . 'All Availability route tests passed.' . PHP_EOL;