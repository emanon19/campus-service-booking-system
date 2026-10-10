<?php

declare(strict_types=1);

use App\Events\Event;
use App\Events\EventDispatcher;
use App\Observers\CriticalObserver;
use App\Observers\Observer;

require dirname(__DIR__) . '/bootstrap.php';

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo 'PASS: ' . $message . PHP_EOL;
};

$event = new class implements Event {
    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [];
    }
};

$dispatcher = new EventDispatcher();

$critical = new class implements CriticalObserver {
    public function handle(Event $event): void
    {
        throw new RuntimeException('critical audit failure');
    }
};

$dispatcher->listen($event::class, $critical);

$criticalFailurePropagated = false;

try {
    $dispatcher->dispatchCritical($event);
} catch (RuntimeException $exception) {
    $criticalFailurePropagated =
        $exception->getMessage() === 'critical audit failure';
}

$assert(
    $criticalFailurePropagated,
    'Critical observer failures propagate'
);

$nonCriticalDispatcher = new EventDispatcher();

$nonCritical = new class implements Observer {
    public function handle(Event $event): void
    {
        throw new RuntimeException('sensitive test detail');
    }
};

$nonCriticalDispatcher->listen($event::class, $nonCritical);

try {
    $nonCriticalDispatcher->dispatchNonCritical($event);
    $nonCriticalFailureContained = true;
} catch (Throwable) {
    $nonCriticalFailureContained = false;
}

$assert(
    $nonCriticalFailureContained,
    'Non-critical observer failures do not propagate'
);

$dispatcher->forgetAll();
$nonCriticalDispatcher->forgetAll();

echo 'Phase 18.10 dispatcher tests completed.' . PHP_EOL;