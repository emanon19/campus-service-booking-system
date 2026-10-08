<?php

declare(strict_types=1);

use App\Repositories\AvailabilityRepository;
use App\Repositories\BaseRepository;

require_once dirname(__DIR__) . '/bootstrap.php';

final class AvailabilityRepositoryTest
{
    public static function run(): void
    {
        self::testClassExists();
        self::testExtendsBaseRepository();
        self::testTableIsBookings();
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
                BaseRepository::class
            ),
            'AvailabilityRepository must extend BaseRepository.'
        );
    }

    private static function testTableIsBookings(): void
    {
        $repository = new AvailabilityRepository();

        $reflection = new ReflectionClass($repository);
        $property = $reflection->getProperty('table');
        $property->setAccessible(true);

        assert(
            $property->getValue($repository) === 'bookings',
            'AvailabilityRepository table must be bookings.'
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