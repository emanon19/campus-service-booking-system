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
    public const MAX_PEAK_BOOKINGS_PER_USER =
        'max_peak_bookings_per_user_per_week';

    public function __construct(
        private readonly PolicyRepository $policyRepository,
        private readonly BookingRepository $bookingRepository
    ) {
    }

    /**
     * Evaluate whether the user may create another peak-hour booking.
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

        return $this->allowsBooking(
            $context->userId(),
            $timeSlot
        );
    }

    /**
     * Evaluate a booking update against the owner's weekly limit.
     *
     * @param int $userId Booking owner identifier.
     * @param TimeSlot $timeSlot Target time slot.
     * @param int $excludeBookingId Existing booking identifier.
     */
    public function canUpdate(
        int $userId,
        TimeSlot $timeSlot,
        int $excludeBookingId
    ): bool {
        return $this->allowsBooking(
            $userId,
            $timeSlot,
            $excludeBookingId
        );
    }

    /**
     * Check the weekly limit, optionally excluding an existing booking.
     *
     * @param int $userId Booking owner identifier.
     * @param TimeSlot $timeSlot Target time slot.
     * @param int|null $excludeBookingId Existing booking to exclude.
     */
    private function allowsBooking(
        int $userId,
        TimeSlot $timeSlot,
        ?int $excludeBookingId = null
    ): bool {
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

        $limit = $this->getConfiguredLimit();

        if ($limit === null) {
            return false;
        }

        $currentCount =
            $this->bookingRepository->countActivePeakBookingsForUserInWeek(
                $userId,
                $slotDate,
                $excludeBookingId
            );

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
                self::MAX_PEAK_BOOKINGS_PER_USER . "'."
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