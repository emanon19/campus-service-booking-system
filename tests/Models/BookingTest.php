<?php

declare(strict_types=1);

use App\Models\Booking;

require_once dirname(__DIR__) . '/bootstrap.php';

$booking = new Booking(
    1,
    10,
    20,
    30,
    'Study group meeting.',
    'pending',
    '2026-10-09 08:00:00+07',
    '2026-10-09 08:00:00+07'
);

$assertions = [
    [
        $booking->getId() === 1,
        'ID is returned correctly.',
    ],
    [
        $booking->getUserId() === 10,
        'User ID is returned correctly.',
    ],
    [
        $booking->getResourceId() === 20,
        'Resource ID is returned correctly.',
    ],
    [
        $booking->getTimeSlotId() === 30,
        'Time slot ID is returned correctly.',
    ],
    [
        $booking->getPurpose() === 'Study group meeting.',
        'Purpose is returned correctly.',
    ],
    [
        $booking->getStatus() === 'pending',
        'Status is returned correctly.',
    ],
    [
        $booking->getCreatedAt() === '2026-10-09 08:00:00+07',
        'Created timestamp is returned correctly.',
    ],
    [
        $booking->getUpdatedAt() === '2026-10-09 08:00:00+07',
        'Updated timestamp is returned correctly.',
    ],
    [
        $booking->getCancelledAt() === null,
        'Cancelled timestamp is null initially.',
    ],
];

$booking->setUserId(11);
$booking->setResourceId(21);
$booking->setTimeSlotId(31);
$booking->setPurpose('Updated purpose.');
$booking->setStatus('approved');
$booking->setCancelledAt(null);

$assertions[] = [
    $booking->getUserId() === 11,
    'User ID setter works.',
];

$assertions[] = [
    $booking->getResourceId() === 21,
    'Resource ID setter works.',
];

$assertions[] = [
    $booking->getTimeSlotId() === 31,
    'Time slot ID setter works.',
];

$assertions[] = [
    $booking->getPurpose() === 'Updated purpose.',
    'Purpose setter works.',
];

$assertions[] = [
    $booking->getStatus() === 'approved',
    'Status setter works.',
];

$assertions[] = [
    $booking->getCancelledAt() === null,
    'Cancelled timestamp setter works.',
];

$array = $booking->toArray();

$assertions[] = [
    $array === [
        'id' => 1,
        'user_id' => 11,
        'resource_id' => 21,
        'time_slot_id' => 31,
        'purpose' => 'Updated purpose.',
        'status' => 'approved',
        'created_at' => '2026-10-09 08:00:00+07',
        'updated_at' => '2026-10-09 08:00:00+07',
        'cancelled_at' => null,
    ],
    'Booking converts to the expected array representation.',
];

$fromArray = Booking::fromArray([
    'id' => '2',
    'user_id' => '12',
    'resource_id' => '22',
    'time_slot_id' => '32',
    'purpose' => 'From array booking.',
    'status' => 'approved',
    'created_at' => '2026-10-09 09:00:00+07',
    'updated_at' => '2026-10-09 09:30:00+07',
    'cancelled_at' => null,
]);

$assertions[] = [
    $fromArray->getId() === 2,
    'fromArray converts ID correctly.',
];

$assertions[] = [
    $fromArray->getUserId() === 12,
    'fromArray converts user ID correctly.',
];

$assertions[] = [
    $fromArray->getResourceId() === 22,
    'fromArray converts resource ID correctly.',
];

$assertions[] = [
    $fromArray->getTimeSlotId() === 32,
    'fromArray converts time slot ID correctly.',
];

$assertions[] = [
    $fromArray->getPurpose() === 'From array booking.',
    'fromArray converts purpose correctly.',
];

$assertions[] = [
    $fromArray->getStatus() === 'approved',
    'fromArray converts status correctly.',
];

$assertions[] = [
    $fromArray->getCancelledAt() === null,
    'fromArray converts null cancellation timestamp correctly.',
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

echo "PASS: Booking model tests completed.\n";