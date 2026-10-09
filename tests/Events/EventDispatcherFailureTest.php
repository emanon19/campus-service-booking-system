<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Events\Event;
use App\Events\EventDispatcher;
use App\Observers\Observer;

$failures = 0;

/**
 * Assert an event-dispatch failure-handling contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the assertion passed.
 */
function assertDispatcherFailure(
    string $name,
    bool $condition
): void {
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

$dispatcher = new EventDispatcher();
$firstListenerCalls = 0;
$lastListenerCalls = 0;

$failingObserver = new class implements Observer {
    public function handle(Event $event): void
    {
        throw new RuntimeException('Intentional listener failure.');
    }
};

$successfulObserver = new class(
    $firstListenerCalls
) implements Observer {
    public function __construct(
        private int &$calls
    ) {
    }

    public function handle(Event $event): void
    {
        $this->calls++;
    }
};

$finalObserver = new class(
    $lastListenerCalls
) implements Observer {
    public function __construct(
        private int &$calls
    ) {
    }

    public function handle(Event $event): void
    {
        $this->calls++;
    }
};

$eventClass = $event::class;

$dispatcher->listen($eventClass, $failingObserver);
$dispatcher->listen($eventClass, $successfulObserver);
$dispatcher->listen($eventClass, $finalObserver);

try {
    $dispatcher->dispatch($event);

    assertDispatcherFailure(
        'Listener exceptions do not escape dispatch.',
        true
    );
} catch (\Throwable) {
    assertDispatcherFailure(
        'Listener exceptions do not escape dispatch.',
        false
    );
}

assertDispatcherFailure(
    'Observers after a failing listener still execute.',
    $firstListenerCalls === 1 && $lastListenerCalls === 1
);

$dispatcher->dispatch($event);

assertDispatcherFailure(
    'Subsequent dispatches still work after a listener failure.',
    $firstListenerCalls === 2 && $lastListenerCalls === 2
);

echo "\n";

if ($failures > 0) {
    echo "Event dispatcher failure tests failed: {$failures}\n";
    exit(1);
}

echo "All event dispatcher failure tests passed.\n";