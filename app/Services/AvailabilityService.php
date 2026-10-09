<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Policies\BookingPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\AvailabilityRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use App\Validators\AvailabilityValidator;
use InvalidArgumentException;

final class AvailabilityService implements ServiceInterface
{
    public function __construct(
        private readonly AvailabilityRepository $availabilityRepository,
        private readonly ResourceRepositoryInterface $resourceRepository,
        private readonly TimeSlotRepository $timeSlotRepository,
        private readonly AvailabilityValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly BookingPolicy $bookingPolicy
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
        $data = [
            'resource_id' => $input['resource_id'] ?? null,
            'time_slot_id' => $input['time_slot_id'] ?? null,
            'booking_date' => $input['booking_date'] ?? null,
        ];

        $this->validator->validate($data);

        $userId = $this->requireUserId(
            $input['user_id'] ?? null
        );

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

        $this->policyEngine->enforce(
            $this->bookingPolicy,
            [
                'user_id' => $userId,
                'action' => 'create',
                'resource_type' => 'booking',
                'resource_id' => $resourceId,
                'attributes' => [
                    'resource' => $resource,
                    'resource_type' => null,
                    'time_slot' => $timeSlot,
                    'resource_id' => $resourceId,
                    'time_slot_id' => $timeSlotId,
                    'booking_date' => $bookingDate,
                ],
            ]
        );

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

    /**
     * @param mixed $value User ID input.
     * @return int Valid user ID.
     */
    private function requireUserId(mixed $value): int
    {
        if (
            !is_int($value)
            && !(
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            throw new InvalidArgumentException(
                'User ID must be a positive integer.'
            );
        }

        $userId = (int) $value;

        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be a positive integer.'
            );
        }

        return $userId;
    }
}