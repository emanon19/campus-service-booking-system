<?php

declare(strict_types=1);

use App\Core\Result;
use App\Services\ServiceInterface;
use App\Services\TimeSlotService;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function checkTimeSlotService(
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
    $reflection = new ReflectionClass(TimeSlotService::class);
    $execute = $reflection->getMethod('execute');

    $interface = new ReflectionClass(ServiceInterface::class);
    $interfaceExecute = $interface->getMethod('execute');

    checkTimeSlotService(
        $reflection->isFinal(),
        'TimeSlotService is final.'
    );

    foreach (
        [
            'list',
            'find',
            'create',
            'update',
            'delete',
            'activate',
            'deactivate',
        ] as $method
    ) {
        checkTimeSlotService(
            $reflection->hasMethod($method),
            "TimeSlotService exposes {$method}."
        );
    }

    checkTimeSlotService(
        $reflection->implementsInterface(ServiceInterface::class),
        'TimeSlotService implements ServiceInterface.'
    );

    $parameters = $execute->getParameters();
    $interfaceParameters = $interfaceExecute->getParameters();

    checkTimeSlotService(
        count($parameters) === count($interfaceParameters),
        'TimeSlotService execute has the same parameter count as ServiceInterface.'
    );

    checkTimeSlotService(
        $parameters[0]->getName() === $interfaceParameters[0]->getName(),
        'TimeSlotService execute parameter name matches ServiceInterface.'
    );

    checkTimeSlotService(
        (string) $parameters[0]->getType()
            === (string) $interfaceParameters[0]->getType(),
        'TimeSlotService execute parameter type matches ServiceInterface.'
    );

    checkTimeSlotService(
        $parameters[0]->isDefaultValueAvailable()
            === $interfaceParameters[0]->isDefaultValueAvailable(),
        'TimeSlotService execute parameter default availability matches ServiceInterface.'
    );

    checkTimeSlotService(
        $parameters[0]->getDefaultValue()
            === $interfaceParameters[0]->getDefaultValue(),
        'TimeSlotService execute parameter default value matches ServiceInterface.'
    );

    checkTimeSlotService(
        (string) $execute->getReturnType()
            === (string) $interfaceExecute->getReturnType(),
        'TimeSlotService execute return type matches ServiceInterface.'
    );

    checkTimeSlotService(
        (string) $execute->getReturnType() === Result::class,
        'TimeSlotService execute returns Result.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All TimeSlotService tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
}