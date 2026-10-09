<?php

declare(strict_types=1);

use App\Database\Database;
use App\Models\Booking;
use App\Repositories\BookingRepository;
use App\Support\SearchCriteria;

require_once dirname(__DIR__) . '/bootstrap.php';

$db = Database::getInstance()->getConnection();
$repository = new BookingRepository();

$db->beginTransaction();

$assertions = [];
$failed = false;

try {
    $suffix = bin2hex(random_bytes(4));

    $userId = (int) $db->query(
        "INSERT INTO users (
            username,
            email,
            password_hash,
            full_name,
            phone
        ) VALUES (
            'booking_repo_user_{$suffix}',
            'booking_repo_{$suffix}@example.com',
            'test-hash',
            'Booking Repository Test User',
            NULL
        )
        RETURNING id"
    )->fetchColumn();

    $resourceTypeId = (int) $db->query(
        "INSERT INTO resource_types (
            name,
            description
        ) VALUES (
            'Booking Repository Type {$suffix}',
            'Repository test resource type.'
        )
        RETURNING id"
    )->fetchColumn();

    $locationId = (int) $db->query(
        "INSERT INTO locations (
            name,
            building,
            floor,
            room_number
        ) VALUES (
            'Booking Repository Location {$suffix}',
            'Test Building',
            '1',
            '101'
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
            'Booking Repository Resource {$suffix}',
            'BOOKING-{$suffix}'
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

    $booking = new Booking(
        null,
        $userId,
        $resourceId,
        $timeSlotId,
        'Repository test booking.'
    );

    $created = $repository->create($booking);

    $assertions[] = [
        $created->getId() !== null,
        'create returns a persisted booking.',
    ];

    $assertions[] = [
        $created->getUserId() === $userId,
        'create persists the user ID.',
    ];

    $assertions[] = [
        $created->getResourceId() === $resourceId,
        'create persists the resource ID.',
    ];

    $assertions[] = [
        $created->getTimeSlotId() === $timeSlotId,
        'create persists the time slot ID.',
    ];

    $assertions[] = [
        $created->getStatus() === 'pending',
        'create persists the default pending status.',
    ];

    $bookingId = $created->getId();

    if ($bookingId === null) {
        throw new RuntimeException(
            'Test booking ID was not generated.'
        );
    }

    $found = $repository->findById($bookingId);

    $assertions[] = [
        $found !== null,
        'findById returns the booking.',
    ];

    $assertions[] = [
        $found?->getId() === $bookingId,
        'findById returns the correct booking ID.',
    ];

    $userBookings = $repository->findByUserId($userId);

    $assertions[] = [
        count($userBookings) === 1,
        'findByUserId returns the user booking.',
    ];

    $assertions[] = [
        $userBookings[0]->getId() === $bookingId,
        'findByUserId returns the correct booking.',
    ];

    $created->setPurpose('Updated repository booking.');

    $updated = $repository->update($created);

    $assertions[] = [
        $updated,
        'update reports a successful update.',
    ];

    $updatedBooking = $repository->findById($bookingId);

    $assertions[] = [
        $updatedBooking?->getPurpose() === 'Updated repository booking.',
        'update persists mutable booking fields.',
    ];

    $conflict = $repository->hasActiveConflict(
        $resourceId,
        $timeSlotId
    );

    $assertions[] = [
        $conflict,
        'hasActiveConflict detects an active booking.',
    ];

    $excludedConflict = $repository->hasActiveConflict(
        $resourceId,
        $timeSlotId,
        $bookingId
    );

    $assertions[] = [
        !$excludedConflict,
        'hasActiveConflict excludes the requested booking ID.',
    ];

    $searchResults = $repository->search(
        new SearchCriteria(
            filters: [
                'user_id' => $userId,
                'status' => 'pending',
            ]
        )
    );

    $assertions[] = [
        count($searchResults) === 1,
        'search applies booking filters.',
    ];

    $searchResults = $repository->search(
        new SearchCriteria(
            search: 'Updated repository'
        )
    );

    $assertions[] = [
        count($searchResults) === 1,
        'search applies free-text search.',
    ];

    $count = $repository->count(
        new SearchCriteria(
            filters: [
                'user_id' => $userId,
            ]
        )
    );

    $assertions[] = [
        $count === 1,
        'count returns the number of matching bookings.',
    ];

    $cancelled = $repository->cancel(
        $bookingId,
        '2026-10-09 10:00:00+07'
    );

    $assertions[] = [
        $cancelled,
        'cancel reports a successful cancellation.',
    ];

    $cancelledBooking = $repository->findById($bookingId);

    $assertions[] = [
        $cancelledBooking?->getStatus() === 'cancelled',
        'cancel changes the booking status to cancelled.',
    ];

    $assertions[] = [
        $cancelledBooking?->getCancelledAt()
            === '2026-10-09 10:00:00+07',
        'cancel persists the cancellation timestamp.',
    ];

    $conflictAfterCancel = $repository->hasActiveConflict(
        $resourceId,
        $timeSlotId
    );

    $assertions[] = [
        !$conflictAfterCancel,
        'cancelled bookings no longer create active conflicts.',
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

echo "PASS: Booking repository tests completed.\n";