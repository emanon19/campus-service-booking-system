<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Policy;
use App\Policies\AuthorizationContext;
use App\Policies\PeakHourPolicy;
use App\Repositories\PolicyRepository;

$repository = new PolicyRepository();

$createdPolicyIds = [];

try {
    $startPolicy = $repository->findActiveByKey(
        PeakHourPolicy::PEAK_HOURS_START
    );

    if ($startPolicy === null) {
        $startPolicy = $repository->create(
            Policy::fromArray([
                'policy_key' => PeakHourPolicy::PEAK_HOURS_START,
                'policy_value' => '09:00',
                'description' => 'Test peak-hour start.',
                'is_active' => true,
            ])
        );

        $createdPolicyIds[] = $startPolicy->getId();
    }

    $endPolicy = $repository->findActiveByKey(
        PeakHourPolicy::PEAK_HOURS_END
    );

    if ($endPolicy === null) {
        $endPolicy = $repository->create(
            Policy::fromArray([
                'policy_key' => PeakHourPolicy::PEAK_HOURS_END,
                'policy_value' => '17:00',
                'description' => 'Test peak-hour end.',
                'is_active' => true,
            ])
        );

        $createdPolicyIds[] = $endPolicy->getId();
    }

    $policy = new PeakHourPolicy($repository);

    $peakStart = $startPolicy->getPolicyValue();
    $peakEnd = $endPolicy->getPolicyValue();

    $peakStartAt = new \DateTimeImmutable(
        '2026-10-07 ' . $peakStart . ':00'
    );

    $peakEndAt = new \DateTimeImmutable(
        '2026-10-07 ' . $peakEnd . ':00'
    );

    if ($peakEndAt <= $peakStartAt) {
        $peakEndAt = $peakEndAt->modify('+1 day');
    }

    $insideContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'start_time' => $peakStartAt->modify('+15 minutes'),
            'end_time' => $peakStartAt->modify('+30 minutes'),
        ]
    );

    if (!$policy->can($insideContext)) {
        throw new RuntimeException(
            'A time range inside peak hours must be classified as peak.'
        );
    }

    echo "PASS: Time range inside peak hours is classified as peak." . PHP_EOL;

    $outsideEnd = $peakStartAt->modify('-15 minutes');
    $outsideStart = $outsideEnd->modify('-30 minutes');

    $outsideContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'start_time' => $outsideStart,
            'end_time' => $outsideEnd,
        ]
    );

    if ($policy->can($outsideContext)) {
        throw new RuntimeException(
            'A time range before peak hours must not be classified as peak.'
        );
    }

    echo "PASS: Time range outside peak hours is not classified as peak." . PHP_EOL;

    $overlapContext = new AuthorizationContext(
        1,
        'evaluate',
        'booking',
        null,
        null,
        [
            'start_time' => $peakStartAt->modify('-30 minutes'),
            'end_time' => $peakStartAt->modify('+30 minutes'),
        ]
    );

    if (!$policy->can($overlapContext)) {
        throw new RuntimeException(
            'A time range overlapping peak hours must be classified as peak.'
        );
    }

    echo "PASS: Overlapping time range is classified as peak." . PHP_EOL;

    echo "PASS: Peak-hour policy tests." . PHP_EOL;
} finally {
    foreach ($createdPolicyIds as $policyId) {
        if ($policyId !== null) {
            $repository->delete((int) $policyId);
        }
    }
}