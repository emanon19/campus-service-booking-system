<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\AvailabilityRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use App\Validators\AvailabilityValidator;

final class AvailabilityService implements ServiceInterface
{
    public function __construct(
        private readonly AvailabilityRepository $availabilityRepository,
        private readonly ResourceRepositoryInterface $resourceRepository,
        private readonly TimeSlotRepository $timeSlotRepository,
        private readonly AvailabilityValidator $validator
    ) {
    }

    /**
     * Execute a read-only availability check.
     *
     * @param array<string, mixed> $input Availability input.
     * @return Result Availability result.
     */
    public function execute(array $input = []): Result
    {
        $data = [
            'resource_id' => $input['resource_id'] ?? null,
            'time_slot_id' => $input['time_slot_id'] ?? null,
            'booking_date' => $input['booking_date'] ?? null,
        ];

        $this->validator->validate($data);

        $resourceId = (int) $data['resource_id'];
        $timeSlotId = (int) $data['time_slot_id'];
        $bookingDate = trim((string) $data['booking_date']);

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
                'BOOKING_CONFLICT'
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
}