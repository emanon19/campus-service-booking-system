<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$policyPath =
    $root . '/app/Policies/TimeSlotPolicy.php';

$source = file_get_contents($policyPath);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Could not read TimeSlotPolicy.php.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains(
            $source,
            'final class TimeSlotPolicy'
        ),
        'TimeSlotPolicy class exists.',
    ],
    [
        str_contains(
            $source,
            'AuthorizationService'
        ),
        'TimeSlotPolicy uses AuthorizationService.',
    ],
    [
        str_contains(
            $source,
            'canView'
        ),
        'Policy provides view authorization.',
    ],
    [
        str_contains(
            $source,
            'canCreate'
        ),
        'Policy provides create authorization.',
    ],
    [
        str_contains(
            $source,
            'canUpdate'
        ),
        'Policy provides update authorization.',
    ],
    [
        str_contains(
            $source,
            'canDelete'
        ),
        'Policy provides delete authorization.',
    ],
    [
        str_contains(
            $source,
            "'activate'"
        )
        || str_contains(
            $source,
            '"activate"'
        )
        || str_contains(
            $source,
            'activate'
        ),
        'Policy supports activate authorization.',
    ],
    [
        str_contains(
            $source,
            "'deactivate'"
        )
        || str_contains(
            $source,
            '"deactivate"'
        )
        || str_contains(
            $source,
            'deactivate'
        ),
        'Policy supports deactivate authorization.',
    ],
    [
        str_contains(
            $source,
            'has_booking_reference'
        ),
        'Policy handles booking references.',
    ],
    [
        str_contains(
            $source,
            'is_system_required'
        ),
        'Policy handles system-required slots.',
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

echo "PASS: TimeSlotPolicy tests completed.\n";