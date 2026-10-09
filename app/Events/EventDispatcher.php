<?php

declare(strict_types=1);

namespace App\Events;

use App\Observers\Observer;
use Throwable;
use InvalidArgumentException;

final class EventDispatcher
{
    /**
     * @var array<class-string<Event>, array<int, Observer>>
     */
    private array $observers = [];

    /**
     * Register an observer for an event class.
     *
     * @param class-string<Event> $eventClass Event class.
     * @param Observer $observer Observer instance.
     */
    public function listen(string $eventClass, Observer $observer): void
    {
        if (!is_a($eventClass, Event::class, true)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Event class "%s" must implement %s.',
                    $eventClass,
                    Event::class
                )
            );
        }

        $this->observers[$eventClass] ??= [];

        foreach ($this->observers[$eventClass] as $registeredObserver) {
            if ($registeredObserver === $observer) {
                return;
            }
        }

        $this->observers[$eventClass][] = $observer;
    }

    /**
     * Dispatch an event without allowing listener failures to escape.
     *
     * @param Event $event Event to dispatch.
     */
    public function dispatch(Event $event): void
    {
        $eventClass = $event::class;

        foreach ($this->observers[$eventClass] ?? [] as $observer) {
            try {
                $observer->handle($event);
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'Event listener failed: event=%s observer=%s exception=%s message=%s',
                    $eventClass,
                    $observer::class,
                    $exception::class,
                    $exception->getMessage()
                ));
            }
        }
    }

    /**
     * Remove an observer from an event.
     *
     * @param class-string<Event> $eventClass Event class.
     * @param Observer $observer Observer instance.
     */
    public function forget(string $eventClass, Observer $observer): void
    {
        if (!isset($this->observers[$eventClass])) {
            return;
        }

        $this->observers[$eventClass] = array_values(
            array_filter(
                $this->observers[$eventClass],
                static fn (Observer $registeredObserver): bool =>
                    $registeredObserver !== $observer
            )
        );

        if ($this->observers[$eventClass] === []) {
            unset($this->observers[$eventClass]);
        }
    }

    /**
     * Remove registered observers.
     *
     * @param class-string<Event>|null $eventClass Event class, or null for all.
     */
    public function forgetAll(?string $eventClass = null): void
    {
        if ($eventClass === null) {
            $this->observers = [];
            return;
        }

        unset($this->observers[$eventClass]);
    }

    /**
     * Check whether an event has registered observers.
     *
     * @param class-string<Event> $eventClass Event class.
     */
    public function hasListeners(string $eventClass): bool
    {
        return isset($this->observers[$eventClass])
            && $this->observers[$eventClass] !== [];
    }

    /**
     * Get the number of registered observers for an event.
     *
     * @param class-string<Event> $eventClass Event class.
     */
    public function listenerCount(string $eventClass): int
    {
        return count($this->observers[$eventClass] ?? []);
    }
}