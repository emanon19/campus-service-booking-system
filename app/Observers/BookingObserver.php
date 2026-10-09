<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingUpdated;
use App\Events\Event;
use InvalidArgumentException;

final class BookingObserver implements Observer
{
    public function handle(Event $event): void
    {
        match (true) {
            $event instanceof BookingCreated => $this->handleCreated($event),
            $event instanceof BookingUpdated => $this->handleUpdated($event),
            $event instanceof BookingCancelled => $this->handleCancelled($event),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported booking event: %s.',
                    $event::class
                )
            ),
        };
    }

    private function handleCreated(BookingCreated $event): void
    {
        // Notification, email, and audit integrations belong to later phases.
    }

    private function handleUpdated(BookingUpdated $event): void
    {
        // Notification, email, and audit integrations belong to later phases.
    }

    private function handleCancelled(BookingCancelled $event): void
    {
        // Notification, email, and audit integrations belong to later phases.
    }
}