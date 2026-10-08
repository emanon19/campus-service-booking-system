<?php

declare(strict_types=1);

use App\Core\Result;
use App\Policies\BookingPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\AvailabilityRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use App\Services\AvailabilityService;
use App\Services\ServiceInterface;
use App\Validators\AvailabilityValidator;

require_once dirname(__DIR__) . '/bootstrap.php';

final class AvailabilityServiceTest
{
    public static function run(): void
    {
        self::testClassExists();
        self::testImplementsServiceInterface();
        self::testConstructorDependencies();
        self::testExecuteMethodExists();
    }

    private static function testClassExists(): void
    {
        assert(
            class_exists(AvailabilityService::class),
            'AvailabilityService must exist.'
        );
    }

    private static function testImplementsServiceInterface(): void
    {
        assert(
            is_subclass_of(
                AvailabilityService::class,
                ServiceInterface::class
            ),
            'AvailabilityService must implement ServiceInterface.'
        );
    }

    private static function testConstructorDependencies(): void
    {
        $reflection = new ReflectionMethod(
            AvailabilityService::class,
            '__construct'
        );

        $parameters = $reflection->getParameters();

        assert(
            count($parameters) === 6,
            'AvailabilityService constructor must have six dependencies.'
        );

        $expectedTypes = [
            AvailabilityRepository::class,
            ResourceRepositoryInterface::class,
            TimeSlotRepository::class,
            AvailabilityValidator::class,
            PolicyEngine::class,
            BookingPolicy::class,
        ];

        foreach ($expectedTypes as $index => $expectedType) {
            $type = $parameters[$index]->getType();

            assert(
                $type instanceof ReflectionNamedType
                    && $type->getName() === $expectedType,
                "Dependency {$index} must be {$expectedType}."
            );
        }
    }

    private static function testExecuteMethodExists(): void
    {
        $reflection = new ReflectionMethod(
            AvailabilityService::class,
            'execute'
        );

        $returnType = $reflection->getReturnType();

        assert(
            $returnType instanceof ReflectionNamedType
                && $returnType->getName() === Result::class,
            'AvailabilityService::execute() must return Result.'
        );
    }
}

AvailabilityServiceTest::run();

echo "AvailabilityServiceTest: PASS\n";