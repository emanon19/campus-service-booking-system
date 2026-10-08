<?php

declare(strict_types=1);

use App\Repositories\AvailabilityRepository;

require_once dirname(__DIR__) . '/bootstrap.php';

final class AvailabilityRepositoryTest
{
    public static function run(): void
    {
        self::testClassExists();
        self::testExtendsBaseRepository();
        self::testHasActiveBookingMethodExists();
    }

    private static function testClassExists(): void
    {
        assert(
            class_exists(AvailabilityRepository::class),
            'AvailabilityRepository must exist.'
        );
    }

    private static function testExtendsBaseRepository(): void
    {
        assert(
            is_subclass_of(
                AvailabilityRepository::class,
                \App\Repositories\BaseRepository::class
            ),
            'AvailabilityRepository must extend BaseRepository.'
        );
    }

    private static function testHasActiveBookingMethodExists(): void
    {
        assert(
            method_exists(
                AvailabilityRepository::class,
                'hasActiveBooking'
            ),
            'AvailabilityRepository::hasActiveBooking() must exist.'
        );
    }
}

AvailabilityRepositoryTest::run();

echo "AvailabilityRepositoryTest: PASS\n";