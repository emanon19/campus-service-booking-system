<?php

declare(strict_types=1);

use App\Database\Database;
use App\Repositories\AvailabilityRepository;

require_once dirname(__DIR__) . '/bootstrap.php';

$db = Database::getInstance()->getConnection();
$repository = new AvailabilityRepository();

$db->beginTransaction();

$failed = false;
$assertions = [];

try {
    $suffix = bin2hex(random_bytes(4));

    $userId = (int) $db->query(
        "INSERT INTO users (
            username,
            email,
            password_hash,
            full_name
        ) VALUES (
            'availability_repo_user_{$suffix}',
            'availability_repo_{$suffix}@example.com',
            'test-hash',
            'Availability Repository Test User'
        )
        RETURNING id"
    )->fetchColumn();

    $resourceTypeId = (int) $db->query(
        "INSERT INTO resource_types (
            name,
            description
        ) VALUES (
            'Availability Repository Type {$suffix}',
            'Availability repository test type.'
        )
        RETURNING id"
    )->fetchColumn();

    $locationId = (int) $db->query(
        "INSERT INTO locations (
            name
        ) VALUES (
            'Availability Repository Location {$suffix}'
        )
        RETURNING id"
    )->fetchColumn();

    $resourceId = (int) $db->query(
        "INSERT INTO resources (
            resource_type_id,
            location_id,
            name,
            code
        ) VALUES (
            {$resourceTypeId},
            {$locationId},
            'Availability Repository Resource {$suffix}',
            'AVAILABILITY-{$suffix}'
        )
        RETURNING id"
    )->fetchColumn();

    $timeSlotId = (int) $db->query(
        "INSERT INTO time_slots (
            slot_date,
            start_time,
            end_time,
            is_peak
        ) VALUES (
            CURRENT_DATE + INTERVAL '30 days',
            '09:00',
            '10:00',
            FALSE
        )
        RETURNING id"
    )->fetchColumn();

    $assertions[] = [
        !$repository->hasActiveBooking(
            $resourceId,
            $timeSlotId
        ),
        'hasActiveBooking returns false when no booking exists.',
    ];

    $db->prepare(
        'INSERT INTO bookings (
            user_id,
            resource_id,
            time_slot_id,
            purpose,
            status
        ) VALUES (
            :user_id,
            :resource_id,
            :time_slot_id,
            :purpose,
            :status
        )'
    )->execute([
        'user_id' => $userId,
        'resource_id' => $resourceId,
        'time_slot_id' => $timeSlotId,
        'purpose' => 'Pending availability test.',
        'status' => 'pending',
    ]);

    $assertions[] = [
        $repository->hasActiveBooking(
            $resourceId,
            $timeSlotId
        ),
        'hasActiveBooking detects pending bookings.',
    ];

    $db->exec(
        "UPDATE bookings
         SET status = 'rejected'
         WHERE resource_id = {$resourceId}
           AND time_slot_id = {$timeSlotId}"
    );

    $assertions[] = [
        !$repository->hasActiveBooking(
            $resourceId,
            $timeSlotId
        ),
        'hasActiveBooking ignores rejected bookings.',
    ];

    $db->exec(
        "UPDATE bookings
         SET status = 'approved'
         WHERE resource_id = {$resourceId}
           AND time_slot_id = {$timeSlotId}"
    );

    $assertions[] = [
        $repository->hasActiveBooking(
            $resourceId,
            $timeSlotId
        ),
        'hasActiveBooking detects approved bookings.',
    ];

    $db->exec(
        "UPDATE bookings
         SET status = 'cancelled',
             cancelled_at = CURRENT_TIMESTAMP
         WHERE resource_id = {$resourceId}
           AND time_slot_id = {$timeSlotId}"
    );

    $assertions[] = [
        !$repository->hasActiveBooking(
            $resourceId,
            $timeSlotId
        ),
        'hasActiveBooking ignores cancelled bookings.',
    ];

    foreach ($assertions as [$condition, $message]) {
        if ($condition) {
            echo "PASS: {$message}\n";
            continue;
        }

        echo "FAIL: {$message}\n";
        $failed = true;
    }
} catch (Throwable $exception) {
    echo 'FAIL: ' . $exception->getMessage() . "\n";
    $failed = true;
}

$db->rollBack();

if ($failed) {
    exit(1);
}

echo "PASS: Availability repository conflict tests completed.\n";