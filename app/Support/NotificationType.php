<?php

declare(strict_types=1);

namespace App\Support;

final class NotificationType
{
    public const BOOKING_CREATED = 'booking_created';
    public const BOOKING_APPROVED = 'booking_approved';
    public const BOOKING_REJECTED = 'booking_rejected';
    public const BOOKING_CANCELLED = 'booking_cancelled';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::BOOKING_CREATED,
            self::BOOKING_APPROVED,
            self::BOOKING_REJECTED,
            self::BOOKING_CANCELLED,
        ];
    }

    /**
     * @param string $type Persisted notification type.
     */
    public static function isKnown(string $type): bool
    {
        return in_array($type, self::all(), true);
    }

    private function __construct()
    {
    }
}