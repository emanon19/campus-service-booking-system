<?php

declare(strict_types=1);

namespace App\Support;

use DomainException;

final class BookingStatus
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'approved';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    /**
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        self::PENDING => [
            self::CONFIRMED,
            self::REJECTED,
            self::CANCELLED,
        ],
        self::CONFIRMED => [
            self::CANCELLED,
        ],
        self::REJECTED => [],
        self::CANCELLED => [],
    ];

    /**
     * @var array<string, string>
     */
    private const LABELS = [
        self::PENDING => 'Pending',
        self::CONFIRMED => 'Confirmed',
        self::REJECTED => 'Rejected',
        self::CANCELLED => 'Cancelled',
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::TRANSITIONS);
    }

    /**
     * @param string $status Persisted booking status.
     */
    public static function isKnown(string $status): bool
    {
        return array_key_exists($status, self::TRANSITIONS);
    }

    /**
     * @param string $status Persisted booking status.
     */
    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? 'Unknown';
    }

    /**
     * @param string $from Current persisted status.
     * @param string $to Requested persisted status.
     */
    public static function canTransition(
        string $from,
        string $to
    ): bool {
        return self::isKnown($from)
            && self::isKnown($to)
            && in_array($to, self::TRANSITIONS[$from], true);
    }

    /**
     * @param string $from Current persisted status.
     * @param string $to Requested persisted status.
     */
    public static function assertTransition(
        string $from,
        string $to
    ): void {
        if (!self::isKnown($from)) {
            throw new DomainException(
                sprintf('Unknown current booking status: %s', $from)
            );
        }

        if (!self::isKnown($to)) {
            throw new DomainException(
                sprintf('Unknown target booking status: %s', $to)
            );
        }

        if (!self::canTransition($from, $to)) {
            throw new DomainException(
                sprintf(
                    'Booking status cannot transition from %s to %s.',
                    $from,
                    $to
                )
            );
        }
    }

    /**
     * @param string $status Current persisted status.
     * @return list<string>
     */
    public static function allowedNextStatuses(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }
}