<?php

declare(strict_types=1);

use App\Core\Result;
use App\Services\ServiceInterface;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class ServiceContractTest
{
    public function testServiceInterfaceExists(): void
    {
        $this->assertTrue(
            interface_exists(ServiceInterface::class)
        );
    }

    public function testExecuteMethodExists(): void
    {
        $reflection = new ReflectionClass(
            ServiceInterface::class
        );

        $this->assertTrue(
            $reflection->hasMethod('execute')
        );

        $method = $reflection->getMethod('execute');

        $this->assertTrue(
            $method->isPublic()
        );
    }

    public function testExecuteReturnsResult(): void
    {
        $reflection = new ReflectionClass(
            ServiceInterface::class
        );

        $method = $reflection->getMethod('execute');

        $returnType = $method->getReturnType();

        $this->assertNotNull($returnType);

        $this->assertSame(
            Result::class,
            $returnType->getName()
        );
    }

    public function testExecuteAcceptsInputArray(): void
    {
        $reflection = new ReflectionClass(
            ServiceInterface::class
        );

        $method = $reflection->getMethod('execute');

        $parameters = $method->getParameters();

        $this->assertSame(
            1,
            count($parameters)
        );

        $this->assertSame(
            'input',
            $parameters[0]->getName()
        );

        $this->assertTrue(
            $parameters[0]->isDefaultValueAvailable()
        );

        $this->assertSame(
            [],
            $parameters[0]->getDefaultValue()
        );
    }

    private function assertTrue(bool $condition): void
    {
        if (!$condition) {
            throw new RuntimeException(
                'Assertion failed: expected true.'
            );
        }
    }

    private function assertSame(
        mixed $expected,
        mixed $actual
    ): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf(
                    'Assertion failed. Expected %s, got %s.',
                    var_export($expected, true),
                    var_export($actual, true)
                )
            );
        }
    }

    private function assertNotNull(mixed $value): void
    {
        if ($value === null) {
            throw new RuntimeException(
                'Assertion failed: value must not be null.'
            );
        }
    }
}

$test = new ServiceContractTest();

$methods = [
    'testServiceInterfaceExists',
    'testExecuteMethodExists',
    'testExecuteReturnsResult',
    'testExecuteAcceptsInputArray',
];

$passed = 0;

foreach ($methods as $method) {
    try {
        $test->{$method}();

        $passed++;

        echo "[PASS] {$method}" . PHP_EOL;
    } catch (Throwable $exception) {
        echo "[FAIL] {$method}" . PHP_EOL;
        echo $exception->getMessage() . PHP_EOL;

        exit(1);
    }
}

echo PHP_EOL;
echo 'Service contract tests passed: '
    . $passed
    . '/'
    . count($methods)
    . PHP_EOL;