<?php

declare(strict_types=1);

use App\Controllers\AvailabilityController;
use App\Core\Request;
use App\Core\Response;
use App\Services\AvailabilityService;

require_once dirname(__DIR__) . '/bootstrap.php';

/**
 * Assert that a condition is true.
 *
 * @param bool $condition Assertion condition.
 * @param string $message Failure message.
 */
function assertTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }
}

/**
 * Assert that two values are identical.
 *
 * @param mixed $expected Expected value.
 * @param mixed $actual Actual value.
 * @param string $message Failure message.
 */
function assertSameValue(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            'FAIL: ' . $message
            . ' | Expected: ' . var_export($expected, true)
            . ' | Actual: ' . var_export($actual, true)
        );
    }
}

/**
 * Test controller existence.
 */
function testControllerExists(): void
{
    assertTrue(
        class_exists(AvailabilityController::class),
        'AvailabilityController should exist.'
    );
}

/**
 * Test constructor dependencies.
 */
function testConstructorDependencies(): void
{
    $reflection = new ReflectionClass(
        AvailabilityController::class
    );

    $constructor = $reflection->getConstructor();

    assertTrue(
        $constructor !== null,
        'AvailabilityController should have a constructor.'
    );

    $parameters = $constructor->getParameters();

    assertSameValue(
        2,
        count($parameters),
        'Constructor should have exactly two parameters.'
    );

    assertSameValue(
        Request::class,
        (string) $parameters[0]->getType(),
        'First constructor parameter should be Request.'
    );

    assertSameValue(
        AvailabilityService::class,
        (string) $parameters[1]->getType(),
        'Second constructor parameter should be AvailabilityService.'
    );
}

/**
 * Test check method contract.
 */
function testCheckMethod(): void
{
    $reflection = new ReflectionMethod(
        AvailabilityController::class,
        'check'
    );

    assertTrue(
        $reflection->isPublic(),
        'check() should be public.'
    );

    assertSameValue(
        1,
        $reflection->getNumberOfParameters(),
        'check() should accept exactly one parameter.'
    );

    assertSameValue(
        Request::class,
        (string) $reflection->getParameters()[0]->getType(),
        'check() parameter should be Request.'
    );

    assertSameValue(
        Response::class,
        (string) $reflection->getReturnType(),
        'check() should return Response.'
    );
}

$tests = [
    'testControllerExists',
    'testConstructorDependencies',
    'testCheckMethod',
];

foreach ($tests as $test) {
    $test();

    echo "PASS: {$test}\n";
}

echo "\nAll AvailabilityController tests passed.\n";