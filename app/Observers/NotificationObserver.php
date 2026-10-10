<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\BookingApproved;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingRejected;
use App\Events\Event;
use App\Repositories\NotificationRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\ResourceSupervisorRepository;
use App\Repositories\ResourceTypeRepositoryInterface;
use App\Services\NotificationService;
use App\Support\NotificationContract;
use App\Support\NotificationType;
use InvalidArgumentException;
use RuntimeException;

final class NotificationObserver implements Observer
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly NotificationRepository $notificationRepository,
        private readonly ResourceRepositoryInterface $resourceRepository,
        private readonly ResourceTypeRepositoryInterface $resourceTypeRepository,
        private readonly ResourceSupervisorRepository $resourceSupervisorRepository
    ) {
    }

    public function handle(Event $event): void
    {
        if (
            !$event instanceof BookingCreated
            && !$event instanceof BookingApproved
            && !$event instanceof BookingRejected
            && !$event instanceof BookingCancelled
        ) {
            return;
        }

        $payload = $event->payload();
        $booking = $payload['booking'] ?? null;

        if (!is_array($booking)) {
            throw new InvalidArgumentException(
                'Booking event payload must contain a booking array.'
            );
        }

        $bookingId = $this->positiveId(
            $booking['id'] ?? $payload['booking_id'] ?? null,
            'Booking ID'
        );

        $ownerId = $this->positiveId(
            $booking['user_id'] ?? null,
            'Booking owner ID'
        );

        $resourceId = $this->positiveId(
            $booking['resource_id'] ?? null,
            'Resource ID'
        );

        $definition = $this->definitionFor($event);
        $message = str_replace(
            '{booking_id}',
            (string) $bookingId,
            $definition['message']
        );

        $recipients = [$ownerId];

        if ($event instanceof BookingCreated) {
            if ($this->resourceRequiresApproval($resourceId)) {
                $recipients = array_merge(
                    $recipients,
                    $this->resourceSupervisorRepository
                        ->findSupervisorIdsForResource($resourceId)
                );
            }
        } elseif ($event instanceof BookingCancelled) {
            $recipients = array_merge(
                $recipients,
                $this->resourceSupervisorRepository
                    ->findSupervisorIdsForResource($resourceId)
            );
        }

        $recipients = array_values(array_unique($recipients));

        foreach ($recipients as $recipientId) {
            if ($this->notificationRepository->existsForRecipientAndContent(
                $recipientId,
                $this->notificationTypeFor($event),
                $definition['title'],
                $message
            )) {
                continue;
            }

            $result = $this->notificationService->createNotification([
                'user_id' => $recipientId,
                'type' => $this->notificationTypeFor($event),
                'title' => $definition['title'],
                'message' => $message,
            ]);

            if ($result->isFailure()) {
                throw new RuntimeException(
                    sprintf(
                        'Failed to create %s notification for user %d.',
                        $this->notificationTypeFor($event),
                        $recipientId
                    )
                );
            }
        }
    }

    /**
     * @return array{
     *     event: class-string,
     *     title: string,
     *     message: string,
     *     recipients: list<string>
     * }
     */
    private function definitionFor(Event $event): array
    {
        $type = $this->notificationTypeFor($event);
        $definition = NotificationContract::definitions()[$type] ?? null;

        if (
            !is_array($definition)
            || $definition['event'] !== $event::class
        ) {
            throw new RuntimeException(
                sprintf('No notification contract exists for %s.', $event::class)
            );
        }

        return $definition;
    }

    private function notificationTypeFor(Event $event): string
    {
        return match (true) {
            $event instanceof BookingCreated => NotificationType::BOOKING_CREATED,
            $event instanceof BookingApproved => NotificationType::BOOKING_APPROVED,
            $event instanceof BookingRejected => NotificationType::BOOKING_REJECTED,
            $event instanceof BookingCancelled => NotificationType::BOOKING_CANCELLED,
            default => throw new InvalidArgumentException(
                sprintf('Unsupported notification event: %s', $event::class)
            ),
        };
    }

    private function resourceRequiresApproval(int $resourceId): bool
    {
        $resource = $this->resourceRepository->findById($resourceId);

        if ($resource === null) {
            throw new RuntimeException(
                sprintf('Resource %d could not be found.', $resourceId)
            );
        }

        $resourceType = $this->resourceTypeRepository->findById(
            $resource->getResourceTypeId()
        );

        if ($resourceType === null) {
            throw new RuntimeException(
                sprintf(
                    'Resource type %d could not be found.',
                    $resource->getResourceTypeId()
                )
            );
        }

        return $resourceType->requiresApproval();
    }

    private function positiveId(mixed $value, string $label): int
    {
        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value <= 0
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $label)
            );
        }

        return (int) $value;
    }
}