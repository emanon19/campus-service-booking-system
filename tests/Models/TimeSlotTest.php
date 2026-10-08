<?php

declare(strict_types=1);

use App\Models\TimeSlot;

require dirname(__DIR__) . '/bootstrap.php';

$slot = new TimeSlot(
    1,
    '2026-10-07',
    '08:00:00',
    '09:00:00',
    true,
    true,
    '2026-10-07 07:00:00+07'
);

$assertions = [
    [
        $slot->getId() === 1,
        'ID is returned correctly.',
    ],
    [
        $slot->getSlotDate() === '2026-10-07',
        'Slot date is returned correctly.',
    ],
    [
        $slot->getStartTime() === '08:00:00',
        'Start time is returned correctly.',
    ],
    [
        $slot->getEndTime() === '09:00:00',
        'End time is returned correctly.',
    ],
    [
        $slot->isPeak() === true,
        'Peak status is returned correctly.',
    ],
    [
        $slot->isActive() === true,
        'Active status is returned correctly.',
    ],
    [
        $slot->getCreatedAt() === '2026-10-07 07:00:00+07',
        'Created timestamp is returned correctly.',
    ],
];

$slot->setSlotDate('2026-10-08');
$slot->setStartTime('10:00:00');
$slot->setEndTime('11:00:00');
$slot->setPeak(false);
$slot->setActive(false);

$assertions[] = [
    $slot->getSlotDate() === '2026-10-08',
    'Slot date setter works.',
];

$assertions[] = [
    $slot->getStartTime() === '10:00:00',
    'Start time setter works.',
];

$assertions[] = [
    $slot->getEndTime() === '11:00:00',
    'End time setter works.',
];

$assertions[] = [
    $slot->isPeak() === false,
    'Peak setter works.',
];

$assertions[] = [
    $slot->isActive() === false,
    'Active setter works.',
];

$array = $slot->toArray();

$assertions[] = [
    $array === [
        'id' => 1,
        'slot_date' => '2026-10-08',
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
        'is_peak' => false,
        'is_active' => false,
        'created_at' => '2026-10-07 07:00:00+07',
    ],
    'Time slot converts to the expected array representation.',
];

$fromArray = TimeSlot::fromArray([
    'id' => '2',
    'slot_date' => '2026-10-09',
    'start_time' => '12:00:00',
    'end_time' => '13:00:00',
    'is_peak' => 'true',
    'is_active' => 'false',
    'created_at' => '2026-10-07 08:00:00+07',
]);

$assertions[] = [
    $fromArray->getId() === 2,
    'fromArray converts ID correctly.',
];

$assertions[] = [
    $fromArray->isPeak() === true,
    'fromArray converts peak status correctly.',
];

$assertions[] = [
    $fromArray->isActive() === false,
    'fromArray converts active status correctly.',
];

$failed = false;

foreach ($assertions as [$condition, $message]) {
    if ($condition) {
        echo "PASS: {$message}\n";
        continue;
    }

    echo "FAIL: {$message}\n";
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "PASS: TimeSlot model tests completed.\n";