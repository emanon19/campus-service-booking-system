<?php

declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Validators\TimeSlotValidator;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function checkTimeSlotValidator(
    bool $condition,
    string $message
): void {
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

function expectTimeSlotValidationFailure(
    TimeSlotValidator $validator,
    array $data,
    string $message
): void {
    try {
        $validator->validate($data);
    } catch (ValidationException) {
        checkTimeSlotValidator(
            true,
            $message
        );

        return;
    }

    checkTimeSlotValidator(
        false,
        $message
    );
}

try {
    $validator = new TimeSlotValidator();

    $validator->validate([
        'slot_date' => '2026-10-07',
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
        'is_peak' => true,
        'is_active' => true,
    ]);

    checkTimeSlotValidator(
        true,
        'Valid time slot data passes validation.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [],
        'Missing required time slot fields are rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Empty slot date is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '   ',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Whitespace-only slot date is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-02-30',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Invalid calendar date is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '07-10-2026',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Invalid slot date format is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '08:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Invalid start time format is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '08:00:00',
            'end_time' => '09:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Invalid end time format is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '09:00:00',
            'end_time' => '08:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'End time before start time is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '09:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => true,
        ],
        'Equal start and end times are rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => 'true',
            'is_active' => true,
        ],
        'Non-boolean peak status is rejected.'
    );

    expectTimeSlotValidationFailure(
        $validator,
        [
            'slot_date' => '2026-10-07',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'is_peak' => true,
            'is_active' => 'true',
        ],
        'Non-boolean active status is rejected.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All TimeSlotValidator tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}