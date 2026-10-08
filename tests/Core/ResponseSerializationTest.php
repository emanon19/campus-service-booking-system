<?php

declare(strict_types=1);

use App\Core\Response;
use App\Core\Result;
use App\Models\TimeSlot;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$failed = false;

/**
 * Assert a condition.
 *
 * @param bool $condition Assertion condition.
 * @param string $message Assertion message.
 */
function assertPass(bool $condition, string $message): void
{
    global $failed;

    if ($condition) {
        echo "PASS: {$message}\n";
        return;
    }

    echo "FAIL: {$message}\n";
    $failed = true;
}

$timeSlot = new TimeSlot(
    1,
    '2026-10-07',
    '08:00:00',
    '09:00:00',
    true,
    true,
    '2026-10-07T00:00:00+00:00'
);

$result = Result::success([$timeSlot]);

$response = Response::fromResult($result);

$payload = json_decode(
    (string) $response->content(),
    true,
    512,
    JSON_THROW_ON_ERROR
);

assertPass(
    isset($payload['data'][0]),
    'Response serializes model objects inside result arrays.'
);

assertPass(
    $payload['data'][0]['id'] === 1,
    'Serialized model contains the ID.'
);

assertPass(
    $payload['data'][0]['slot_date'] === '2026-10-07',
    'Serialized model contains the slot date.'
);

assertPass(
    $payload['data'][0]['start_time'] === '08:00:00',
    'Serialized model contains the start time.'
);

assertPass(
    $payload['data'][0]['end_time'] === '09:00:00',
    'Serialized model contains the end time.'
);

assertPass(
    $payload['data'][0]['is_peak'] === true,
    'Serialized model contains peak status.'
);

assertPass(
    $payload['data'][0]['is_active'] === true,
    'Serialized model contains active status.'
);

if ($failed) {
    exit(1);
}

echo "PASS: Response serialization tests completed.\n";