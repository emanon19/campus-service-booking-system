<?php

declare(strict_types=1);

namespace App\Events;

use App\Observers\CriticalObserver;
use App\Observers\Observer;
use InvalidArgumentException;
use Throwable;

final class EventDispatcher
{
    /**
     * @var array<class-string<Event>, array<int, Observer>>
     */
    private array $observers = [];

    /**
     * @param class-string<Event> $eventClass
     */
    public function listen(string $eventClass, Observer $observer): void
    {
        if (!is_a($eventClass, Event::class, true)) {
            throw new InvalidArgumentException(
                sprintf('Event class "%s" must implement %s.', $eventClass, Event::class)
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
     * Dispatch critical observers and allow failures to propagate.
     *
     * @throws Throwable
     */
    public function dispatchCritical(Event $event): void
    {
        foreach ($this->observers[$event::class] ?? [] as $observer) {
            if ($observer instanceof CriticalObserver) {
                $observer->handle($event);
            }
        }
    }

    /**
     * Dispatch non-critical observers without changing the committed result.
     */
    public function dispatchNonCritical(Event $event): void
    {
        foreach ($this->observers[$event::class] ?? [] as $observer) {
            if ($observer instanceof CriticalObserver) {
                continue;
            }

            try {
                $observer->handle($event);
            } catch (Throwable $exception) {
                $this->logListenerFailure($event, $observer, $exception);
            }
        }
    }

    /**
     * Backwards-compatible best-effort dispatch.
     */
    public function dispatch(Event $event): void
    {
        foreach ($this->observers[$event::class] ?? [] as $observer) {
            try {
                $observer->handle($event);
            } catch (Throwable $exception) {
                $this->logListenerFailure($event, $observer, $exception);
            }
        }
    }

    /**
     * Remove an observer from an event.
     *
     * @param class-string<Event> $eventClass
     */
    public function forget(string $eventClass, Observer $observer): void
    {
        if (!isset($this->observers[$eventClass])) {
            return;
        }

        $this->observers[$eventClass] = array_values(
            array_filter(
                $this->observers[$eventClass],
                static fn (Observer $registered): bool => $registered !== $observer
            )
        );

        if ($this->observers[$eventClass] === []) {
            unset($this->observers[$eventClass]);
        }
    }

    /**
     * @param class-string<Event>|null $eventClass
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
     * @param class-string<Event> $eventClass
     */
    public function hasListeners(string $eventClass): bool
    {
        return !empty($this->observers[$eventClass]);
    }

    /**
     * @param class-string<Event> $eventClass
     */
    public function listenerCount(string $eventClass): int
    {
        return count($this->observers[$eventClass] ?? []);
    }

    private function logListenerFailure(
        Event $event,
        Observer $observer,
        Throwable $exception
    ): void {
        error_log(sprintf(
            'Event listener failed: event=%s observer=%s exception=%s',
            $event::class,
            $observer::class,
            $exception::class
        ));
    }
}