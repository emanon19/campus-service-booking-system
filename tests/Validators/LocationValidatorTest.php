<?php

declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Validators\LocationValidator;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function checkLocationValidator(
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

function expectLocationValidationFailure(
    LocationValidator $validator,
    array $data,
    string $message
): void {
    try {
        $validator->validate($data);
    } catch (ValidationException) {
        checkLocationValidator(
            true,
            $message
        );

        return;
    }

    checkLocationValidator(
        false,
        $message
    );
}

try {
    $validator = new LocationValidator();

    $validator->validate([
        'name' => 'Building A - Room 101',
        'building' => 'Building A',
        'floor' => '1',
        'room_number' => '101',
        'description' => 'First-floor study room.',
        'is_active' => true,
    ]);

    checkLocationValidator(
        true,
        'Valid location data passes validation.'
    );

    expectLocationValidationFailure(
        $validator,
        [],
        'Missing location name is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => '',
        ],
        'Empty location name is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => '   ',
        ],
        'Whitespace-only location name is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => str_repeat('A', 151),
        ],
        'Location name longer than 150 characters is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => 'Valid Location',
            'building' => str_repeat('B', 151),
        ],
        'Building longer than 150 characters is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => 'Valid Location',
            'floor' => str_repeat('F', 51),
        ],
        'Floor longer than 50 characters is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => 'Valid Location',
            'room_number' => str_repeat('R', 51),
        ],
        'Room number longer than 50 characters is rejected.'
    );

    $validator->validate([
        'name' => 'Valid Location',
        'building' => null,
        'floor' => null,
        'room_number' => null,
        'description' => null,
        'is_active' => true,
    ]);

    checkLocationValidator(
        true,
        'Nullable location fields accept null values.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'name' => 'Valid Location',
            'is_active' => 'true',
        ],
        'Non-boolean active status is rejected.'
    );

    expectLocationValidationFailure(
        $validator,
        [
            'id' => 'invalid',
            'name' => 'Valid Location',
        ],
        'Non-integer location ID is rejected.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All LocationValidator tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}
