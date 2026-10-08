<?php

declare(strict_types=1);

use App\Models\TimeSlot;
use App\Repositories\TimeSlotRepository;
use App\Support\SearchCriteria;
use PHPUnit\Framework\TestCase;

final class TimeSlotRepositoryTest extends TestCase
{
    public function testRepositoryUsesTimeSlotsTable(): void
    {
        $repository = new TimeSlotRepository();

        $reflection = new ReflectionClass($repository);
        $property = $reflection->getProperty('table');

        self::assertSame(
            'time_slots',
            $property->getValue($repository)
        );
    }

    public function testTimeSlotCanBeCreatedFromRepositoryRow(): void
    {
        $slot = TimeSlot::fromArray([
            'id' => 1,
            'slot_date' => '2026-10-07',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
            'created_at' => '2026-10-07 08:00:00+07',
        ]);

        self::assertSame(1, $slot->getId());
        self::assertSame('2026-10-07', $slot->getSlotDate());
        self::assertSame('08:00:00', $slot->getStartTime());
        self::assertSame('09:00:00', $slot->getEndTime());
        self::assertTrue($slot->isPeak());
        self::assertTrue($slot->isActive());
    }

    public function testSearchCriteriaSupportsTimeSlotFilters(): void
    {
        $criteria = new SearchCriteria(
            filters: [
                'slot_date' => '2026-10-07',
                'is_peak' => true,
                'is_active' => true,
            ],
            sort: [
                'start_time' => 'ASC',
            ],
            limit: 10,
            offset: 0
        );

        self::assertSame(
            '2026-10-07',
            $criteria->filter('slot_date')
        );

        self::assertTrue(
            $criteria->filter('is_peak')
        );

        self::assertTrue(
            $criteria->filter('is_active')
        );

        self::assertSame(
            'ASC',
            $criteria->sortBy('start_time')
        );

        self::assertSame(10, $criteria->limit());
        self::assertSame(0, $criteria->offset());
    }
}