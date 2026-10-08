<?php

declare(strict_types=1);

namespace App\Policies;

use App\Repositories\PolicyRepository;
use InvalidArgumentException;

final class BookingLimitPolicy extends AbstractPolicy
{
    public const MAX_PEAK_BOOKINGS_PER_USER = 'max_peak_bookings_per_user';

    public function __construct(
        private readonly PolicyRepository $policyRepository
    ) {
    }

    /**
     * Evaluate whether the user may create another peak-hour booking.
     *
     * @param AuthorizationContext $context Authorization context.
     */
    public function can(AuthorizationContext $context): bool
    {
        $isPeak = $context->attribute('is_peak');

        if (!is_bool($isPeak)) {
            throw new InvalidArgumentException(
                'Booking-limit policy requires a boolean is_peak attribute.'
            );
        }

        if (!$isPeak) {
            return true;
        }

        $currentCount = $context->attribute('active_peak_bookings');

        if (
            !is_int($currentCount)
            && !(
                is_string($currentCount)
                && ctype_digit($currentCount)
            )
        ) {
            throw new InvalidArgumentException(
                'Booking-limit policy requires a valid active_peak_bookings value.'
            );
        }

        $currentCount = (int) $currentCount;

        if ($currentCount < 0) {
            throw new InvalidArgumentException(
                'Booking-limit policy requires active_peak_bookings to be non-negative.'
            );
        }

        $limit = $this->getConfiguredLimit();

        if ($limit === null) {
            return false;
        }

        return $currentCount < $limit;
    }

    /**
     * Retrieve and validate the configured peak-booking limit.
     *
     * @return int|null Configured limit or null when unavailable.
     */
    private function getConfiguredLimit(): ?int
    {
        $policy = $this->policyRepository->findActiveByKey(
            self::MAX_PEAK_BOOKINGS_PER_USER
        );

        if ($policy === null) {
            return null;
        }

        $value = trim($policy->getPolicyValue());

        if (!ctype_digit($value)) {
            throw new InvalidArgumentException(
                "Invalid limit configured for policy '" .
                self::MAX_PEAK_BOOKINGS_PER_USER .
                "'."
            );
        }

        $limit = (int) $value;

        if ($limit <= 0) {
            throw new InvalidArgumentException(
                "Policy '" .
                self::MAX_PEAK_BOOKINGS_PER_USER .
                "' must be greater than zero."
            );
        }

        return $limit;
    }
}