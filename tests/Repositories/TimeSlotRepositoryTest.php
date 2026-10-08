<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$repositoryPath =
    $root . '/app/Repositories/TimeSlotRepository.php';

$source = file_get_contents($repositoryPath);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Could not read TimeSlotRepository.php.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains(
            $source,
            'final class TimeSlotRepository extends BaseRepository'
        ),
        'Repository extends BaseRepository.',
    ],
    [
        str_contains(
            $source,
            "\$table = 'time_slots'"
        ),
        'Repository targets the time_slots table.',
    ],
    [
        str_contains($source, 'public function create('),
        'Repository provides create().',
    ],
    [
        str_contains($source, 'public function findById('),
        'Repository provides findById().',
    ],
    [
        str_contains($source, 'public function findAll('),
        'Repository provides findAll().',
    ],
    [
        str_contains($source, 'public function findActive('),
        'Repository provides findActive().',
    ],
    [
        str_contains($source, 'public function findPeak('),
        'Repository provides findPeak().',
    ],
    [
        str_contains($source, 'public function findOffPeak('),
        'Repository provides findOffPeak().',
    ],
    [
        str_contains($source, 'public function update('),
        'Repository provides update().',
    ],
    [
        str_contains($source, 'public function delete('),
        'Repository provides delete().',
    ],
    [
        str_contains($source, 'public function exists('),
        'Repository provides exists().',
    ],
    [
        str_contains($source, 'slot_date'),
        'Repository handles slot_date.',
    ],
    [
        str_contains($source, 'start_time'),
        'Repository handles start_time.',
    ],
    [
        str_contains($source, 'end_time'),
        'Repository handles end_time.',
    ],
    [
        str_contains($source, 'is_peak'),
        'Repository handles is_peak.',
    ],
    [
        str_contains($source, 'is_active'),
        'Repository handles is_active.',
    ],
    [
        str_contains($source, 'date_from'),
        'Repository supports date_from filtering.',
    ],
    [
        str_contains($source, 'date_to'),
        'Repository supports date_to filtering.',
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

echo "PASS: TimeSlotRepository tests completed.\n";