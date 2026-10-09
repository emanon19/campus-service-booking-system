<?php

declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Validators\AbstractValidator;
use App\Validators\BookingValidator;
use App\Validators\ValidatorInterface;

require_once dirname(__DIR__) . '/bootstrap.php';

final class BookingValidatorTest
{
    public static function run(): void
    {
        self::testClassExists();
        self::testExtendsAbstractValidator();
        self::testImplementsValidatorInterface();

        self::testCreateMissingFields();
        self::testCreateInvalidResourceId();
        self::testCreateInvalidTimeSlotId();
        self::testCreateInvalidDate();
        self::testCreateInvalidCalendarDate();
        self::testCreateMissingPurpose();
        self::testCreateValidData();

        self::testUpdateMissingFields();
        self::testUpdateInvalidBookingId();
        self::testUpdateInvalidResourceId();
        self::testUpdateInvalidTimeSlotId();
        self::testUpdateInvalidDate();
        self::testUpdateMissingPurpose();
        self::testUpdateValidData();

        self::testCancelMissingBookingId();
        self::testCancelInvalidBookingId();
        self::testCancelValidData();
    }

    private static function testClassExists(): void
    {
        assert(
            class_exists(BookingValidator::class),
            'BookingValidator must exist.'
        );
    }

    private static function testExtendsAbstractValidator(): void
    {
        assert(
            is_subclass_of(
                BookingValidator::class,
                AbstractValidator::class
            ),
            'BookingValidator must extend AbstractValidator.'
        );
    }

    private static function testImplementsValidatorInterface(): void
    {
        assert(
            is_subclass_of(
                BookingValidator::class,
                ValidatorInterface::class
            ),
            'BookingValidator must implement ValidatorInterface.'
        );
    }

    private static function testCreateMissingFields(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([]);
            },
            'Missing create fields must fail validation.'
        );
    }

    private static function testCreateInvalidResourceId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([
                    'resource_id' => 0,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-10-09',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid resource ID must fail validation.'
        );
    }

    private static function testCreateInvalidTimeSlotId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([
                    'resource_id' => 1,
                    'time_slot_id' => 0,
                    'booking_date' => '2026-10-09',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid time slot ID must fail validation.'
        );
    }

    private static function testCreateInvalidDate(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '09-10-2026',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid create date format must fail validation.'
        );
    }

    private static function testCreateInvalidCalendarDate(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-02-30',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid create calendar date must fail validation.'
        );
    }

    private static function testCreateMissingPurpose(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCreate([
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-10-09',
                ]);
            },
            'Missing booking purpose must fail validation.'
        );
    }

    private static function testCreateValidData(): void
    {
        $validator = new BookingValidator();

        $validator->validateCreate([
            'resource_id' => 1,
            'time_slot_id' => 1,
            'booking_date' => '2026-10-09',
            'purpose' => 'Study',
        ]);

        assert(true);
    }

    private static function testUpdateMissingFields(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([]);
            },
            'Missing update fields must fail validation.'
        );
    }

    private static function testUpdateInvalidBookingId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([
                    'booking_id' => 0,
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-10-09',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid booking ID must fail validation.'
        );
    }

    private static function testUpdateInvalidResourceId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([
                    'booking_id' => 1,
                    'resource_id' => 0,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-10-09',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid update resource ID must fail validation.'
        );
    }

    private static function testUpdateInvalidTimeSlotId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([
                    'booking_id' => 1,
                    'resource_id' => 1,
                    'time_slot_id' => 0,
                    'booking_date' => '2026-10-09',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid update time slot ID must fail validation.'
        );
    }

    private static function testUpdateInvalidDate(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([
                    'booking_id' => 1,
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '10/09/2026',
                    'purpose' => 'Study',
                ]);
            },
            'Invalid update date must fail validation.'
        );
    }

    private static function testUpdateMissingPurpose(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateUpdate([
                    'booking_id' => 1,
                    'resource_id' => 1,
                    'time_slot_id' => 1,
                    'booking_date' => '2026-10-09',
                ]);
            },
            'Missing update purpose must fail validation.'
        );
    }

    private static function testUpdateValidData(): void
    {
        $validator = new BookingValidator();

        $validator->validateUpdate([
            'booking_id' => 1,
            'resource_id' => 2,
            'time_slot_id' => 3,
            'booking_date' => '2026-10-10',
            'purpose' => 'Group study',
        ]);

        assert(true);
    }

    private static function testCancelMissingBookingId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCancel([]);
            },
            'Missing cancellation booking ID must fail validation.'
        );
    }

    private static function testCancelInvalidBookingId(): void
    {
        self::assertValidationFails(
            function (BookingValidator $validator): void {
                $validator->validateCancel([
                    'booking_id' => 0,
                ]);
            },
            'Invalid cancellation booking ID must fail validation.'
        );
    }

    private static function testCancelValidData(): void
    {
        $validator = new BookingValidator();

        $validator->validateCancel([
            'booking_id' => 1,
        ]);

        assert(true);
    }

    /**
     * @param callable(BookingValidator): void $validatorCall
     * @param string $message Assertion message.
     */
    private static function assertValidationFails(
        callable $validatorCall,
        string $message
    ): void {
        $validator = new BookingValidator();

        try {
            $validatorCall($validator);

            assert(false, $message);
        } catch (ValidationException $exception) {
            assert(
                $exception instanceof ValidationException,
                'Validation must throw ValidationException.'
            );
        }
    }
}

BookingValidatorTest::run();

echo "BookingValidatorTest: PASS\n";