<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Policy;
use App\Policies\AuthorizationContext;
use App\Policies\BookingLimitPolicy;
use App\Repositories\PolicyRepository;

$repository = new PolicyRepository();

$policy = $repository->findActiveByKey(
    BookingLimitPolicy::MAX_PEAK_BOOKINGS_PER_USER
);

$createdPolicyId = null;

try {
    if ($policy === null) {
        $policy = $repository->create(
            Policy::fromArray([
                'policy_key' => BookingLimitPolicy::MAX_PEAK_BOOKINGS_PER_USER,
                'policy_value' => '2',
                'description' => 'Test maximum active peak-hour bookings per user.',
                'is_active' => true,
            ])
        );

        $createdPolicyId = $policy->getId();
    }

    $bookingLimitPolicy = new BookingLimitPolicy($repository);

    $nonPeakContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'is_peak' => false,
            'active_peak_bookings' => 2,
        ]
    );

    if (!$bookingLimitPolicy->can($nonPeakContext)) {
        throw new RuntimeException(
            'Non-peak bookings must not be restricted by the peak-booking limit.'
        );
    }

    echo "PASS: Non-peak booking bypasses peak-booking limit." . PHP_EOL;

    $belowLimitContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'is_peak' => true,
            'active_peak_bookings' => 1,
        ]
    );

    if (!$bookingLimitPolicy->can($belowLimitContext)) {
        throw new RuntimeException(
            'A peak-hour booking below the configured limit must be allowed.'
        );
    }

    echo "PASS: Peak-hour booking below limit is allowed." . PHP_EOL;

    $atLimitContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'is_peak' => true,
            'active_peak_bookings' => 2,
        ]
    );

    if ($bookingLimitPolicy->can($atLimitContext)) {
        throw new RuntimeException(
            'A peak-hour booking at the configured limit must be rejected.'
        );
    }

    echo "PASS: Peak-hour booking at limit is rejected." . PHP_EOL;

    $aboveLimitContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'is_peak' => true,
            'active_peak_bookings' => 3,
        ]
    );

    if ($bookingLimitPolicy->can($aboveLimitContext)) {
        throw new RuntimeException(
            'A peak-hour booking above the configured limit must be rejected.'
        );
    }

    echo "PASS: Peak-hour booking above limit is rejected." . PHP_EOL;

    echo "PASS: Booking-limit policy tests." . PHP_EOL;
} finally {
    if ($createdPolicyId !== null) {
        $repository->delete((int) $createdPolicyId);
    }
}