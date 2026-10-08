<?php

declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Validators\AbstractValidator;
use App\Validators\AvailabilityValidator;
use App\Validators\ValidatorInterface;

require_once dirname(__DIR__) . '/bootstrap.php';

final class AvailabilityValidatorTest
{
    public static function run(): void
    {
        self::testClassExists();
        self::testExtendsAbstractValidator();
        self::testImplementsValidatorInterface();
        self::testMissingFields();
        self::testInvalidResourceId();
        self::testInvalidTimeSlotId();
        self::testInvalidDate();
        self::testInvalidCalendarDate();
        self::testValidData();
    }

    private static function testClassExists(): void
    {
        assert(
            class_exists(AvailabilityValidator::class),
            'AvailabilityValidator must exist.'
        );
    }

    private static function testExtendsAbstractValidator(): void
    {
        assert(
            is_subclass_of(
                AvailabilityValidator::class,
                AbstractValidator::class
            ),
            'AvailabilityValidator must extend AbstractValidator.'
        );
    }

    private static function testImplementsValidatorInterface(): void
    {
        assert(
            is_subclass_of(
                AvailabilityValidator::class,
                ValidatorInterface::class
            ),
            'AvailabilityValidator must implement ValidatorInterface.'
        );
    }

    private static function testMissingFields(): void
    {
        self::assertValidationFails(
            [],
            'Missing fields must fail validation.'
        );
    }

    private static function testInvalidResourceId(): void
    {
        self::assertValidationFails(
            [
                'resource_id' => 0,
                'time_slot_id' => 1,
                'booking_date' => '2026-10-09',
            ],
            'Invalid resource ID must fail validation.'
        );
    }

    private static function testInvalidTimeSlotId(): void
    {
        self::assertValidationFails(
            [
                'resource_id' => 1,
                'time_slot_id' => 0,
                'booking_date' => '2026-10-09',
            ],
            'Invalid time slot ID must fail validation.'
        );
    }

    private static function testInvalidDate(): void
    {
        self::assertValidationFails(
            [
                'resource_id' => 1,
                'time_slot_id' => 1,
                'booking_date' => '09-10-2026',
            ],
            'Invalid date format must fail validation.'
        );
    }

    private static function testInvalidCalendarDate(): void
    {
        self::assertValidationFails(
            [
                'resource_id' => 1,
                'time_slot_id' => 1,
                'booking_date' => '2026-02-30',
            ],
            'Invalid calendar date must fail validation.'
        );
    }

    private static function testValidData(): void
    {
        $validator = new AvailabilityValidator();

        $validator->validate([
            'resource_id' => 1,
            'time_slot_id' => 1,
            'booking_date' => '2026-10-09',
        ]);

        assert(true);
    }

    /**
     * @param array<string, mixed> $data Validation data.
     * @param string $message Assertion message.
     */
    private static function assertValidationFails(
        array $data,
        string $message
    ): void {
        $validator = new AvailabilityValidator();

        try {
            $validator->validate($data);

            assert(false, $message);
        } catch (ValidationException $exception) {
            assert(
                $exception instanceof ValidationException,
                'Validation must throw ValidationException.'
            );
        }
    }
}

AvailabilityValidatorTest::run();

echo "AvailabilityValidatorTest: PASS\n";