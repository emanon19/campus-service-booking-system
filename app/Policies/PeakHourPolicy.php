<?php

declare(strict_types=1);

namespace App\Policies;

use App\Repositories\PolicyRepository;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final class PeakHourPolicy extends AbstractPolicy
{
    public const PEAK_HOURS_START = 'peak_hours_start';
    public const PEAK_HOURS_END = 'peak_hours_end';

    public function __construct(
        private readonly PolicyRepository $policyRepository
    ) {
    }

    /**
     * Evaluate whether the supplied time range overlaps peak hours.
     *
     * @param AuthorizationContext $context Authorization context.
     */
    public function can(AuthorizationContext $context): bool
    {
        $start = $context->attribute('start_time');
        $end = $context->attribute('end_time');

        if (!$start instanceof DateTimeInterface) {
            throw new InvalidArgumentException(
                'Peak-hour policy requires a valid start_time.'
            );
        }

        if (!$end instanceof DateTimeInterface) {
            throw new InvalidArgumentException(
                'Peak-hour policy requires a valid end_time.'
            );
        }

        if ($end <= $start) {
            throw new InvalidArgumentException(
                'Peak-hour policy requires end_time to be after start_time.'
            );
        }

        $peakStart = $this->getConfiguredTime(self::PEAK_HOURS_START);
        $peakEnd = $this->getConfiguredTime(self::PEAK_HOURS_END);

        if ($peakStart === null || $peakEnd === null) {
            return false;
        }

        return $this->overlapsPeakHours(
            $start,
            $end,
            $peakStart,
            $peakEnd
        );
    }

    /**
     * Determine whether a time range overlaps the configured peak period.
     *
     * @param DateTimeInterface $start Booking start time.
     * @param DateTimeInterface $end Booking end time.
     * @param string $peakStart Peak-hour start time.
     * @param string $peakEnd Peak-hour end time.
     */
    private function overlapsPeakHours(
        DateTimeInterface $start,
        DateTimeInterface $end,
        string $peakStart,
        string $peakEnd
    ): bool {
        $date = $start->format('Y-m-d');

        $peakStartAt = new DateTimeImmutable(
            "{$date} {$peakStart}:00",
            $start->getTimezone()
        );

        $peakEndAt = new DateTimeImmutable(
            "{$date} {$peakEnd}:00",
            $start->getTimezone()
        );

        if ($peakEndAt <= $peakStartAt) {
            $peakEndAt = $peakEndAt->modify('+1 day');
        }

        return $start < $peakEndAt && $end > $peakStartAt;
    }

    /**
     * Retrieve and validate a configured policy time.
     *
     * @param string $policyKey Policy configuration key.
     * @return string|null Valid HH:MM value or null when unavailable.
     */
    private function getConfiguredTime(string $policyKey): ?string
    {
        $policy = $this->policyRepository->findActiveByKey($policyKey);

        if ($policy === null) {
            return null;
        }

        $value = trim($policy->getPolicyValue());

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) {
            throw new InvalidArgumentException(
                "Invalid time configured for policy '{$policyKey}'."
            );
        }

        return $value;
    }
}