<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\AvailabilityRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use InvalidArgumentException;

final class AvailabilityService implements ServiceInterface
{
    public function __construct(
        private readonly AvailabilityRepository $availabilityRepository,
        private readonly ResourceRepositoryInterface $resourceRepository,
        private readonly TimeSlotRepository $timeSlotRepository
    ) {
    }

    /**
     * Execute an availability check.
     *
     * @param array<string, mixed> $input Availability input.
     * @return Result Availability result.
     */
    public function execute(array $input = []): Result
    {
        $resourceId = $this->requirePositiveInt(
            $input['resource_id'] ?? null,
            'Resource ID'
        );

        $timeSlotId = $this->requirePositiveInt(
            $input['time_slot_id'] ?? null,
            'Time slot ID'
        );

        $bookingDate = $input['booking_date'] ?? null;

        if (!is_string($bookingDate) || !$this->isValidDate($bookingDate)) {
            throw new InvalidArgumentException(
                'Booking date must be a valid date in YYYY-MM-DD format.'
            );
        }

        $resource = $this->resourceRepository->findById($resourceId);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'INVALID_RESOURCE'
            );
        }

        if (
            !$resource->isActive()
            || $resource->getStatus() !== 'available'
        ) {
            return Result::failure(
                'Resource is not available.',
                'RESOURCE_INACTIVE'
            );
        }

        $timeSlot = $this->timeSlotRepository->findById($timeSlotId);

        if ($timeSlot === null) {
            return Result::failure(
                'Time slot not found.',
                'INVALID_TIME_SLOT'
            );
        }

        if ($timeSlot->getSlotDate() !== $bookingDate) {
            return Result::failure(
                'Time slot does not belong to the booking date.',
                'INVALID_TIME_SLOT'
            );
        }

        if (!$timeSlot->isActive()) {
            return Result::failure(
                'Time slot is not available.',
                'TIME_SLOT_INACTIVE'
            );
        }

        if (
            $this->availabilityRepository->hasActiveBooking(
                $resourceId,
                $timeSlotId
            )
        ) {
            return Result::failure(
                'Resource is already booked for this time slot.',
                'BOOKED'
            );
        }

        return Result::success(
            [
                'available' => true,
                'status' => 'AVAILABLE',
                'resource_id' => $resourceId,
                'time_slot_id' => $timeSlotId,
                'booking_date' => $bookingDate,
            ],
            'Resource is available.'
        );
    }

    /**
     * @param mixed $value Input value.
     * @param string $field Field name.
     * @return int Normalized positive integer.
     */
    private function requirePositiveInt(
        mixed $value,
        string $field
    ): int {
        if (
            !is_int($value)
            && !(
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            throw new InvalidArgumentException(
                "{$field} must be a positive integer."
            );
        }

        $value = (int) $value;

        if ($value <= 0) {
            throw new InvalidArgumentException(
                "{$field} must be a positive integer."
            );
        }

        return $value;
    }

    /**
     * @param string $bookingDate Booking date.
     * @return bool Whether the date is valid.
     */
    private function isValidDate(string $bookingDate): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
            return false;
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $bookingDate
        );

        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false) {
            return false;
        }

        if (
            $errors !== false
            && (
                $errors['warning_count'] > 0
                || $errors['error_count'] > 0
            )
        ) {
            return false;
        }

        return $date->format('Y-m-d') === $bookingDate;
    }
}