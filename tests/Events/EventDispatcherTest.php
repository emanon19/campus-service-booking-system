<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Events\Event;
use App\Events\EventDispatcher;
use App\Observers\Observer;
use RuntimeException;

$failures = 0;

/**
 * Assert an event dispatcher contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertEventDispatcher(string $name, bool $condition): void
{
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";
        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}

$event = new class implements Event {
    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [];
    }
};

$eventClass = $event::class;
$calls = 0;

$observer = new class($calls) implements Observer {
    public function __construct(
        private int &$calls
    ) {
    }

    public function handle(Event $event): void
    {
        $this->calls++;
    }
};

$dispatcher = new EventDispatcher();

assertEventDispatcher(
    'Dispatcher initially has no listeners.',
    !$dispatcher->hasListeners($eventClass)
);

$dispatcher->listen($eventClass, $observer);
$dispatcher->listen($eventClass, $observer);

assertEventDispatcher(
    'Registering the same observer twice does not duplicate registration.',
    $dispatcher->listenerCount($eventClass) === 1
);

$dispatcher->dispatch($event);

assertEventDispatcher(
    'One dispatch invokes the registered observer once.',
    $calls === 1
);

$dispatcher->forget($eventClass, $observer);

assertEventDispatcher(
    'Removing an observer clears its registration.',
    !$dispatcher->hasListeners($eventClass)
);

$dispatcher->dispatch($event);

assertEventDispatcher(
    'Removed observers are not invoked.',
    $calls === 1
);

$dispatcher->listen($eventClass, $observer);
$dispatcher->forgetAll($eventClass);

assertEventDispatcher(
    'forgetAll removes listeners for the specified event.',
    !$dispatcher->hasListeners($eventClass)
);

$dispatcher->listen($eventClass, $observer);
$dispatcher->forgetAll();

assertEventDispatcher(
    'forgetAll without an event clears every listener.',
    !$dispatcher->hasListeners($eventClass)
);

$dispatcher->forgetAll();

$failingObserver = new class implements Observer {
    public function handle(Event $event): void
    {
        throw new RuntimeException('Expected observer failure.');
    }
};

$successfulCalls = 0;

$successfulObserver = new class($successfulCalls) implements Observer {
    public function __construct(
        private int &$calls
    ) {
    }

    public function handle(Event $event): void
    {
        $this->calls++;
    }
};

$dispatcher->listen($eventClass, $failingObserver);
$dispatcher->listen($eventClass, $successfulObserver);

$dispatchThrew = false;

try {
    $dispatcher->dispatch($event);
} catch (\Throwable) {
    $dispatchThrew = true;
}

assertEventDispatcher(
    'Observer exceptions do not escape dispatch.',
    !$dispatchThrew
);

assertEventDispatcher(
    'Dispatch continues after an observer fails.',
    $successfulCalls === 1
);

echo "\n";

if ($failures > 0) {
    echo "Event dispatcher tests failed: {$failures}\n";
    exit(1);
}

echo "All event dispatcher tests passed.\n";