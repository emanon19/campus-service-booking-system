<?php

declare(strict_types=1);

use App\Controllers\TimeSlotController;
use App\Core\Request;
use App\Core\Response;
use App\Services\TimeSlotService;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function checkTimeSlotController(
    bool $condition,
    string $message
): void {
    global $results;

    if (!$condition) {
        throw new RuntimeException("FAIL: {$message}");
    }

    $results[] = $message;
}

try {
    $reflection = new ReflectionClass(TimeSlotController::class);

    checkTimeSlotController(
        $reflection->isFinal(),
        'TimeSlotController is final.'
    );

    checkTimeSlotController(
        $reflection->isSubclassOf(
            \App\Controllers\Controller::class
        ),
        'TimeSlotController extends Controller.'
    );

    foreach (
        [
            'index',
            'show',
            'store',
            'update',
            'destroy',
            'activate',
            'deactivate',
        ] as $method
    ) {
        checkTimeSlotController(
            $reflection->hasMethod($method),
            "TimeSlotController exposes {$method}."
        );

        checkTimeSlotController(
            $reflection->getMethod($method)->isPublic(),
            "TimeSlotController {$method} method is public."
        );

        checkTimeSlotController(
            (string) $reflection->getMethod($method)->getReturnType()
                === Response::class,
            "TimeSlotController {$method} returns Response."
        );
    }

    $constructor = $reflection->getConstructor();

    checkTimeSlotController(
        $constructor !== null,
        'TimeSlotController has a constructor.'
    );

    $parameters = $constructor->getParameters();

    checkTimeSlotController(
        count($parameters) === 2,
        'TimeSlotController constructor has two parameters.'
    );

    checkTimeSlotController(
        $parameters[0]->getName() === 'request',
        'TimeSlotController constructor request parameter is correct.'
    );

    checkTimeSlotController(
        (string) $parameters[0]->getType() === Request::class,
        'TimeSlotController constructor request type is correct.'
    );

    checkTimeSlotController(
        $parameters[1]->getName() === 'service',
        'TimeSlotController constructor service parameter is correct.'
    );

    checkTimeSlotController(
        (string) $parameters[1]->getType() === TimeSlotService::class,
        'TimeSlotController constructor service type is correct.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All TimeSlotController tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
}