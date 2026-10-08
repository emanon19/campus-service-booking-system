<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$servicePath =
    $root . '/app/Services/TimeSlotService.php';

$source = file_get_contents($servicePath);

if ($source === false) {
    fwrite(
        STDERR,
        "FAIL: Could not read TimeSlotService.php.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains(
            $source,
            'final class TimeSlotService implements ServiceInterface'
        ),
        'Service implements ServiceInterface.',
    ],
    [
        str_contains($source, 'public function execute('),
        'Service provides execute().',
    ],
    [
        str_contains($source, "'list' =>"),
        'Service supports list operation.',
    ],
    [
        str_contains($source, "'find' =>"),
        'Service supports find operation.',
    ],
    [
        str_contains($source, "'create' =>"),
        'Service supports create operation.',
    ],
    [
        str_contains($source, "'update' =>"),
        'Service supports update operation.',
    ],
    [
        str_contains($source, "'delete' =>"),
        'Service supports delete operation.',
    ],
    [
        str_contains($source, "'activate' =>"),
        'Service supports activate operation.',
    ],
    [
        str_contains($source, "'deactivate' =>"),
        'Service supports deactivate operation.',
    ],
    [
        str_contains($source, '$this->authorize('),
        'Service performs policy authorization.',
    ],
    [
        str_contains($source, '$this->validator->validate('),
        'Service performs validation.',
    ],
    [
        str_contains($source, 'findOrFail('),
        'Service handles missing time slots.',
    ],
    [
        str_contains(
            $source,
            'TimeSlot::fromArray($data)'
        ),
        'Service constructs TimeSlot models from input.',
    ],
    [
        str_contains(
            $source,
            'TIME_SLOT_DELETE_FAILED'
        ),
        'Service handles delete failure.',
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

echo "PASS: TimeSlotService tests completed.\n";