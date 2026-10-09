<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TimeSlot;
use App\Repositories\BookingRepository;
use App\Repositories\PolicyRepository;
use DateTimeImmutable;
use InvalidArgumentException;

final class BookingLimitPolicy extends AbstractPolicy
{
    public const MAX_PEAK_BOOKINGS_PER_USER = 'max_peak_bookings_per_user_per_week';

    public function __construct(
        private readonly PolicyRepository $policyRepository,
        private readonly BookingRepository $bookingRepository
    ) {
    }

    /**
     * Evaluate whether the user may create another peak-hour booking.
     *
     * Peak status and the current booking count are derived from
     * server-side booking/time-slot data.
     *
     * @param AuthorizationContext $context Authorization context.
     */
    public function can(AuthorizationContext $context): bool
    {
        $timeSlot = $context->attribute('time_slot');

        if (!$timeSlot instanceof TimeSlot) {
            throw new InvalidArgumentException(
                'Booking-limit policy requires a valid time slot.'
            );
        }

        if (!$timeSlot->isPeak()) {
            return true;
        }

        $slotDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $timeSlot->getSlotDate()
        );

        if ($slotDate === false) {
            throw new InvalidArgumentException(
                'Booking-limit policy requires a valid time slot date.'
            );
        }

        $currentCount = $this->bookingRepository
            ->countActivePeakBookingsForUserInWeek(
                $context->userId(),
                $slotDate
            );

        $limit = $this->getConfiguredLimit();

        if ($limit === null) {
            return false;
        }

        return $currentCount < $limit;
    }

    /**
     * Retrieve and validate the configured weekly peak-booking limit.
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