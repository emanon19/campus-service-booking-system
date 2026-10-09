<?php

declare(strict_types=1);

use App\Core\View;

require_once dirname(__DIR__) . '/bootstrap.php';

$view = new View();

$html = $view->render(
    'bookings/index',
    [
        'title' => 'My Bookings',
        'baseUrl' => '/ins3064/finalterm/campus-booking/public',
        'csrfToken' => 'test-csrf-token',
    ]
);

$assertions = [
    'Booking page root exists' =>
        str_contains($html, 'id="bookingsPage"'),

    'Resource selector exists' =>
        str_contains($html, 'id="booking-resource"'),

    'Booking date selector exists' =>
        str_contains($html, 'id="booking-date"'),

    'Time slot container exists' =>
        str_contains($html, 'id="booking-time-slots"'),

    'Availability feedback exists' =>
        str_contains($html, 'id="booking-availability-feedback"'),

    'Booking history table exists' =>
        str_contains($html, 'id="my-bookings-body"'),

    'Refresh button exists' =>
        str_contains($html, 'id="refresh-bookings"'),

    'Create booking link exists' =>
        str_contains($html, '/bookings/create'),

    'Availability API URL is configured' =>
        str_contains($html, '/api/availability'),
];

$failed = false;

foreach ($assertions as $description => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $description . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

if ($failed) {
    exit(1);
}

echo 'All booking view tests passed.' . PHP_EOL;