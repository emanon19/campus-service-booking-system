<?php

declare(strict_types=1);

use App\Models\Notification;
use App\Support\NotificationType;

require_once dirname(__DIR__) . '/bootstrap.php';

function notificationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$notification = new Notification(
    null,
    7,
    NotificationType::BOOKING_CREATED,
    'Booking submitted',
    'Your booking #12 has been submitted.'
);

notificationAssert($notification->getId() === null, 'New notification ID should be null.');
notificationAssert($notification->getUserId() === 7, 'Recipient ID mismatch.');
notificationAssert(!$notification->isRead(), 'New notification should be unread.');
notificationAssert($notification->getReadAt() === null, 'Unread notification must not have read_at.');

$readAt = new DateTimeImmutable('2026-10-09T10:00:00+07:00');
$notification->markAsRead($readAt);

notificationAssert($notification->isRead(), 'Notification should be read.');
notificationAssert(
    $notification->getReadAt()?->getTimestamp() === $readAt->getTimestamp(),
    'Read timestamp mismatch.'
);

$notification->markAsRead(new DateTimeImmutable('2026-10-09T11:00:00+07:00'));

notificationAssert(
    $notification->getReadAt()?->getTimestamp() === $readAt->getTimestamp(),
    'Repeated marking must preserve the original read timestamp.'
);

$persisted = Notification::fromArray([
    'id' => '15',
    'user_id' => '7',
    'type' => NotificationType::BOOKING_APPROVED,
    'title' => 'Booking approved',
    'message' => 'Your booking #12 has been approved.',
    'is_read' => 'f',
    'read_at' => null,
    'created_at' => '2026-10-09 10:00:00+07',
]);

notificationAssert($persisted->getId() === 15, 'Database ID hydration failed.');
notificationAssert(!$persisted->isRead(), 'PostgreSQL unread value hydration failed.');
notificationAssert(
    $persisted->toApiArray()['type'] === NotificationType::BOOKING_APPROVED,
    'API serialization failed.'
);

try {
    new Notification(
        null,
        7,
        'unknown_type',
        'Title',
        'Message'
    );

    throw new RuntimeException('Unknown notification type should be rejected.');
} catch (InvalidArgumentException) {
}

try {
    new Notification(
        null,
        7,
        NotificationType::BOOKING_CREATED,
        'Title',
        'Message',
        true
    );

    throw new RuntimeException('Read notification without read_at should be rejected.');
} catch (InvalidArgumentException) {
}

echo "All Notification model tests passed." . PHP_EOL;