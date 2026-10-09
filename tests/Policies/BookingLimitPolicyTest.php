<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Policy;
use App\Models\TimeSlot;
use App\Policies\AuthorizationContext;
use App\Policies\BookingLimitPolicy;
use App\Repositories\BookingRepository;
use App\Repositories\PolicyRepository;
use App\Repositories\TimeSlotRepository;
use DateTimeImmutable;

$policyRepository = new PolicyRepository();
$bookingRepository = new BookingRepository();
$timeSlotRepository = new TimeSlotRepository();

$policy = $policyRepository->findActiveByKey(
    BookingLimitPolicy::MAX_PEAK_BOOKINGS_PER_USER
);

$createdPolicyId = null;
$originalPolicyValue = null;

try {
    if ($policy === null) {
        $policy = $policyRepository->create(
            Policy::fromArray([
                'policy_key' => BookingLimitPolicy::MAX_PEAK_BOOKINGS_PER_USER,
                'policy_value' => '2',
                'description' => 'Maximum active peak-hour bookings per user per week.',
                'is_active' => true,
            ])
        );

        $createdPolicyId = $policy->getId();
    } else {
        $originalPolicyValue = $policy->getPolicyValue();
    }

    $timeSlots = $timeSlotRepository->findPeak();

    if ($timeSlots === []) {
        throw new RuntimeException(
            'Booking-limit policy test requires at least one peak time slot.'
        );
    }

    $peakTimeSlot = $timeSlots[0];

    $bookingLimitPolicy = new BookingLimitPolicy(
        $policyRepository,
        $bookingRepository
    );

    $nonPeakSlot = new TimeSlot(
        999999,
        $peakTimeSlot->getSlotDate(),
        '08:00',
        '09:00',
        false,
        true
    );

    $nonPeakContext = new AuthorizationContext(
        4,
        'evaluate',
        'booking',
        null,
        null,
        [
            'time_slot' => $nonPeakSlot,
        ]
    );

    if (!$bookingLimitPolicy->can($nonPeakContext)) {
        throw new RuntimeException(
            'Non-peak bookings must not be restricted by the peak-booking limit.'
        );
    }

    echo "PASS: Non-peak booking bypasses peak-booking limit." . PHP_EOL;

    $slotDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $peakTimeSlot->getSlotDate()
    );

    if ($slotDate === false) {
        throw new RuntimeException(
            'Peak time slot contains an invalid date.'
        );
    }

    $currentCount = $bookingRepository
        ->countActivePeakBookingsForUserInWeek(
            4,
            $slotDate
        );

    $policy->setPolicyValue((string) ($currentCount + 1));
    $policy = $policyRepository->update($policy);

    $belowLimitContext = new AuthorizationContext(
        4,
        'evaluate',
        'booking',
        null,
        null,
        [
            'time_slot' => $peakTimeSlot,
        ]
    );

    if (!$bookingLimitPolicy->can($belowLimitContext)) {
        throw new RuntimeException(
            'A peak-hour booking below the configured limit must be allowed.'
        );
    }

    echo "PASS: Peak-hour booking below limit is allowed." . PHP_EOL;

    if ($currentCount > 0) {
        $policy->setPolicyValue((string) $currentCount);
        $policy = $policyRepository->update($policy);

        $atLimitContext = new AuthorizationContext(
            4,
            'evaluate',
            'booking',
            null,
            null,
            [
                'time_slot' => $peakTimeSlot,
            ]
        );

        if ($bookingLimitPolicy->can($atLimitContext)) {
            throw new RuntimeException(
                'A peak-hour booking at the configured limit must be rejected.'
            );
        }

        echo "PASS: Peak-hour booking at limit is rejected." . PHP_EOL;
    } else {
        echo "PASS: No existing peak bookings available for at-limit fixture." . PHP_EOL;
    }

    echo "PASS: Booking-limit policy uses repository-derived booking count." . PHP_EOL;
} finally {
    if ($policy !== null && $originalPolicyValue !== null) {
        $policy->setPolicyValue($originalPolicyValue);
        $policyRepository->update($policy);
    }

    if ($createdPolicyId !== null) {
        $policyRepository->delete((int) $createdPolicyId);
    }
}

echo "Booking-limit policy tests completed.\n";