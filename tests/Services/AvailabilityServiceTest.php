<?php

declare(strict_types=1);

use App\Core\Result;
use App\Repositories\AvailabilityRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\TimeSlotRepository;
use App\Services\AvailabilityService;
use App\Services\ServiceInterface;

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
            count($parameters) === 3,
            'AvailabilityService constructor must have three dependencies.'
        );

        assert(
            $parameters[0]->getType() instanceof ReflectionNamedType
                && $parameters[0]->getType()->getName()
                    === AvailabilityRepository::class,
            'First dependency must be AvailabilityRepository.'
        );

        assert(
            $parameters[1]->getType() instanceof ReflectionNamedType
                && $parameters[1]->getType()->getName()
                    === ResourceRepositoryInterface::class,
            'Second dependency must be ResourceRepositoryInterface.'
        );

        assert(
            $parameters[2]->getType() instanceof ReflectionNamedType
                && $parameters[2]->getType()->getName()
                    === TimeSlotRepository::class,
            'Third dependency must be TimeSlotRepository.'
        );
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