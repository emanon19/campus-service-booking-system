<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class NotificationContract
{
    public const READ_STATE_UNREAD = 'unread';
    public const READ_STATE_READ = 'read';

    public const ORDER_CREATED_AT_DESC = 'created_at_desc';

    /**
     * @return array<string, array{
     *     event: class-string,
     *     title: string,
     *     message: string,
     *     recipients: list<string>
     * }>
     */
    public static function definitions(): array
    {
        return [
            NotificationType::BOOKING_CREATED => [
                'event' => \App\Events\BookingCreated::class,
                'title' => 'Booking submitted',
                'message' => 'Your booking #{booking_id} has been submitted.',
                'recipients' => [
                    'booking_owner',
                    'assigned_supervisors_if_approval_required',
                ],
            ],
            NotificationType::BOOKING_APPROVED => [
                'event' => \App\Events\BookingApproved::class,
                'title' => 'Booking approved',
                'message' => 'Your booking #{booking_id} has been approved.',
                'recipients' => ['booking_owner'],
            ],
            NotificationType::BOOKING_REJECTED => [
                'event' => \App\Events\BookingRejected::class,
                'title' => 'Booking rejected',
                'message' => 'Your booking #{booking_id} has been rejected.',
                'recipients' => ['booking_owner'],
            ],
            NotificationType::BOOKING_CANCELLED => [
                'event' => \App\Events\BookingCancelled::class,
                'title' => 'Booking cancelled',
                'message' => 'Your booking #{booking_id} has been cancelled.',
                'recipients' => [
                    'booking_owner',
                    'assigned_supervisors',
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     user_id: int,
     *     type: string,
     *     title: string,
     *     message: string,
     *     is_read: bool,
     *     read_at: ?string,
     *     created_at: string
     * }
     */
    public static function serialize(array $notification): array
    {
        $required = [
            'id',
            'user_id',
            'type',
            'title',
            'message',
            'is_read',
            'read_at',
            'created_at',
        ];

        foreach ($required as $field) {
            if (!array_key_exists($field, $notification)) {
                throw new InvalidArgumentException(
                    sprintf('Missing notification field: %s.', $field)
                );
            }
        }

        $isRead = filter_var(
            $notification['is_read'],
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if (
            !is_numeric($notification['id'])
            || !is_numeric($notification['user_id'])
            || !is_string($notification['type'])
            || !NotificationType::isKnown($notification['type'])
            || !is_string($notification['title'])
            || !is_string($notification['message'])
            || $isRead === null
            || !is_string($notification['created_at'])
            || (
                $notification['read_at'] !== null
                && !is_string($notification['read_at'])
            )
            || ($isRead && $notification['read_at'] === null)
            || (!$isRead && $notification['read_at'] !== null)
        ) {
            throw new InvalidArgumentException(
                'Invalid notification data.'
            );
        }

        return [
            'id' => (int) $notification['id'],
            'user_id' => (int) $notification['user_id'],
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'is_read' => $isRead,
            'read_at' => $notification['read_at'],
            'created_at' => $notification['created_at'],
        ];
    }

    private function __construct()
    {
    }
}