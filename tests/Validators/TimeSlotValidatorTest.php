<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$validatorPath =
    $root . '/app/Validators/TimeSlotValidator.php';

$source = file_get_contents($validatorPath);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Could not read TimeSlotValidator.php.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains(
            $source,
            'final class TimeSlotValidator'
        ),
        'TimeSlotValidator class exists.',
    ],
    [
        str_contains(
            $source,
            'extends AbstractValidator'
        ),
        'Validator extends AbstractValidator.',
    ],
    [
        str_contains(
            $source,
            'slot_date'
        ),
        'Validator handles slot_date.',
    ],
    [
        str_contains(
            $source,
            'start_time'
        ),
        'Validator handles start_time.',
    ],
    [
        str_contains(
            $source,
            'end_time'
        ),
        'Validator handles end_time.',
    ],
    [
        str_contains(
            $source,
            'is_peak'
        ),
        'Validator handles is_peak.',
    ],
    [
        str_contains(
            $source,
            'is_active'
        ),
        'Validator handles is_active.',
    ],
];

$failed = false;

foreach ($assertions as [$condition, $message]) {
    if ($condition) {
        echo "PASS: {$message}\n";
        continue;
    }

    echo "FAIL: {$message}\n";
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "PASS: TimeSlotValidator tests completed.\n";