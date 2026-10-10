<?php

declare(strict_types=1);

use App\Events\BookingCreated;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Models\Booking;
use App\Models\Notification;
use App\Observers\Observer;
use App\Support\NotificationContract;
use App\Support\NotificationType;
use App\Validators\NotificationValidator;
use App\Exceptions\ValidationException;

require dirname(__DIR__) . '/bootstrap.php';

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;

/**
 * Run one assertion group.
 *
 * @param string $name Test name.
 * @param callable(): void $test Test callback.
 */
$test = static function (string $name, callable $test) use (
    &$passed,
    &$failed
): void {
    try {
        $test();
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "[FAIL] {$name}: {$exception->getMessage()}" . PHP_EOL;
    }
};

/**
 * Assert a condition.
 *
 * @param bool $condition Condition to verify.
 * @param string $message Failure message.
 */
$assert = static function (
    bool $condition,
    string $message = 'Assertion failed.'
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

/**
 * Assert that a callback throws the expected exception.
 *
 * @param callable(): mixed $callback Callback to execute.
 * @param class-string<Throwable> $exceptionClass Expected exception class.
 */
$assertThrows = static function (
    callable $callback,
    string $exceptionClass
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $exceptionClass) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Expected %s, got %s.',
            $exceptionClass,
            $exception::class
        ));
    }

    throw new RuntimeException(
        sprintf('Expected %s, but no exception was thrown.', $exceptionClass)
    );
};

/**
 * Read a project file for a source-contract assertion.
 *
 * @param string $relativePath Path relative to the project root.
 */
$readSource = static function (string $relativePath) use ($root): string {
    $path = $root . DIRECTORY_SEPARATOR . $relativePath;

    if (!is_file($path)) {
        throw new RuntimeException("Required file does not exist: {$relativePath}");
    }

    $source = file_get_contents($path);

    if ($source === false) {
        throw new RuntimeException("Could not read file: {$relativePath}");
    }

    return $source;
};

$test('Notification model serializes a persisted unread notification', static function () use ($assert): void {
    $notification = new Notification(
        id: 10,
        userId: 20,
        type: NotificationType::BOOKING_CREATED,
        title: 'Booking submitted',
        message: 'Your booking #30 has been submitted.',
        isRead: false,
        readAt: null,
        createdAt: new DateTimeImmutable('2026-10-09T08:00:00+07:00')
    );

    $data = $notification->toApiArray();

    $assert($data['id'] === 10, 'Notification ID was not serialized.');
    $assert($data['user_id'] === 20, 'Recipient ID was not serialized.');
    $assert($data['is_read'] === false, 'Unread state was not preserved.');
    $assert($data['read_at'] === null, 'Unread notification must have no read timestamp.');
    $assert($data['type'] === NotificationType::BOOKING_CREATED, 'Notification type was not preserved.');
});

$test('Notification read transition preserves the original timestamp', static function () use ($assert): void {
    $notification = new Notification(
        id: 11,
        userId: 20,
        type: NotificationType::BOOKING_APPROVED,
        title: 'Booking approved',
        message: 'Your booking #30 has been approved.',
        createdAt: new DateTimeImmutable('2026-10-09T08:00:00+07:00')
    );

    $firstReadAt = new DateTimeImmutable('2026-10-09T09:00:00+07:00');
    $notification->markAsRead($firstReadAt);
    $notification->markAsRead(new DateTimeImmutable('2026-10-09T10:00:00+07:00'));

    $assert($notification->isRead(), 'Notification should be marked as read.');
    $assert(
        $notification->getReadAt()?->getTimestamp() === $firstReadAt->getTimestamp(),
        'Repeated read transition changed the original timestamp.'
    );
});

$test('Notification model rejects inconsistent read state', static function () use ($assertThrows): void {
    $assertThrows(
        static fn () => new Notification(
            id: 12,
            userId: 20,
            type: NotificationType::BOOKING_CREATED,
            title: 'Booking submitted',
            message: 'Your booking has been submitted.',
            isRead: true,
            readAt: null
        ),
        InvalidArgumentException::class
    );
});

$test('Notification contract rejects inconsistent read timestamp', static function () use ($assertThrows): void {
    $assertThrows(
        static fn () => NotificationContract::serialize([
            'id' => 1,
            'user_id' => 2,
            'type' => NotificationType::BOOKING_CREATED,
            'title' => 'Booking submitted',
            'message' => 'Your booking has been submitted.',
            'is_read' => true,
            'read_at' => null,
            'created_at' => '2026-10-09T08:00:00+07:00',
        ]),
        InvalidArgumentException::class
    );
});

$test('Notification validator rejects an empty title', static function () use ($assertThrows): void {
    $validator = new NotificationValidator();

    $assertThrows(
        static fn () => $validator->validateCreate([
            'user_id' => 20,
            'type' => NotificationType::BOOKING_CREATED,
            'title' => '   ',
            'message' => 'Your booking has been submitted.',
        ]),
        ValidationException::class
    );
});

$test('Notification validator rejects an unknown notification type', static function () use ($assertThrows): void {
    $validator = new NotificationValidator();

    $assertThrows(
        static fn () => $validator->validateCreate([
            'user_id' => 20,
            'type' => 'unknown_type',
            'title' => 'Example',
            'message' => 'Example message.',
        ]),
        ValidationException::class
    );
});

$test('Event dispatcher registers an observer only once', static function () use ($assert): void {
    $dispatcher = new EventDispatcher();

    $observer = new class implements Observer {
        public int $calls = 0;

        public function handle(Event $event): void
        {
            $this->calls++;
        }
    };

    $dispatcher->listen(BookingCreated::class, $observer);
    $dispatcher->listen(BookingCreated::class, $observer);

    $assert(
        $dispatcher->listenerCount(BookingCreated::class) === 1,
        'Duplicate observer registration was not ignored.'
    );

    $dispatcher->dispatch(new BookingCreated(
        new Booking(
            id: 30,
            userId: 20,
            resourceId: 5,
            timeSlotId: 8,
            purpose: 'Study session',
            status: 'pending'
        )
    ));

    $assert($observer->calls === 1, 'Observer should receive the event once.');
});

$test('Event dispatcher isolates observer failures', static function () use ($assert): void {
    $dispatcher = new EventDispatcher();

    $failingObserver = new class implements Observer {
        public function handle(Event $event): void
        {
            throw new RuntimeException('Expected test exception.');
        }
    };

    $followingObserver = new class implements Observer {
        public int $calls = 0;

        public function handle(Event $event): void
        {
            $this->calls++;
        }
    };

    $dispatcher->listen(BookingCreated::class, $failingObserver);
    $dispatcher->listen(BookingCreated::class, $followingObserver);

    $dispatcher->dispatch(new BookingCreated(
        new Booking(
            id: 31,
            userId: 20,
            resourceId: 5,
            timeSlotId: 8,
            purpose: 'Study session',
            status: 'pending'
        )
    ));

    $assert(
        $followingObserver->calls === 1,
        'A failing observer prevented a subsequent observer from running.'
    );
});

$test('Booking service schedules lifecycle events after commit', static function () use ($readSource, $assert): void {
    $source = $readSource('app/Services/BookingService.php');

    $assert(
        str_contains($source, '$this->transaction->afterCommit('),
        'Booking events must be scheduled through Transaction::afterCommit().'
    );

    foreach (
        [
            'new BookingCreated($created)',
            'new BookingUpdated($before, $updated)',
            'new BookingCancelled($cancelled)',
        ] as $eventConstruction
    ) {
        $assert(
            str_contains($source, $eventConstruction),
            "Missing booking lifecycle event: {$eventConstruction}"
        );
    }
});

$test('Notification observer includes recipient ownership and duplicate checks', static function () use ($readSource, $assert): void {
    $source = $readSource('app/Observers/NotificationObserver.php');

    $assert(
        str_contains($source, 'existsForRecipientAndContent'),
        'Observer must check for an existing notification before creating one.'
    );

    $assert(
        str_contains($source, 'findSupervisorIdsForResource'),
        'Observer must resolve assigned supervisors for applicable events.'
    );

    $assert(
        str_contains($source, 'createNotification'),
        'Observer must create notifications through NotificationService.'
    );
});

$test('Application registers notification observer for supported booking events', static function () use ($readSource, $assert): void {
    $source = $readSource('public/index.php');

    foreach (
        [
            'BookingCreated::class',
            'BookingApproved::class',
            'BookingRejected::class',
            'BookingCancelled::class',
            'new NotificationObserver(',
        ] as $registration
    ) {
        $assert(
            str_contains($source, $registration),
            "Missing notification observer registration: {$registration}"
        );
    }
});

$test('Notification API routes include read and unread operations', static function () use ($readSource, $assert): void {
    $source = $readSource('routes/api.php');

    foreach (
        [
            '/api/notifications',
            '/api/notifications/unread-count',
            '/api/notifications/read-all',
            '/api/notifications/{id}/read',
        ] as $route
    ) {
        $assert(
            str_contains($source, $route),
            "Missing notification API route: {$route}"
        );
    }
});

echo PHP_EOL;
echo sprintf("Results: %d passed, %d failed.%s", $passed, $failed, PHP_EOL);

exit($failed === 0 ? 0 : 1);