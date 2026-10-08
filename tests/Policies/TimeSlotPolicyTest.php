<?php

declare(strict_types=1);

use App\Models\TimeSlot;
use App\Policies\AuthorizationContext;
use App\Policies\TimeSlotPolicy;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function checkTimeSlotPolicy(
    bool $condition,
    string $message
): void {
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

try {
    $reflection = new ReflectionClass(TimeSlotPolicy::class);

    checkTimeSlotPolicy(
        $reflection->isFinal(),
        'TimeSlotPolicy is final.'
    );

    checkTimeSlotPolicy(
        $reflection->getMethod('can')->isPublic(),
        'TimeSlotPolicy exposes the required can method.'
    );

    $context = new AuthorizationContext(
        1,
        'delete',
        'time_slot',
        10,
        new TimeSlot(
            10,
            '2026-10-07',
            '08:00:00',
            '09:00:00',
            false,
            true,
            '2026-10-07 08:00:00+07'
        ),
        [
            'has_booking_reference' => true,
        ]
    );

    checkTimeSlotPolicy(
        $context->attribute('has_booking_reference') === true,
        'Booking reference protection attribute is available.'
    );

    checkTimeSlotPolicy(
        $context->resource() instanceof TimeSlot,
        'Time slot resource is available in authorization context.'
    );

    checkTimeSlotPolicy(
        $context->resource()->getId() === 10,
        'Time slot resource ID is available in authorization context.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All TimeSlotPolicy tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}