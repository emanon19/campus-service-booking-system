<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$clientPath = $root . '/public/assets/js/pages/time-slots/time-slots.js';
$pagePath = $root . '/public/assets/js/pages/time-slots/time-slots-page.js';
$viewPath = $root . '/resources/views/admin/time-slots.php';

$client = file_get_contents($clientPath);
$page = file_get_contents($pagePath);
$view = file_get_contents($viewPath);

if ($client === false) {
    fwrite(STDERR, "FAIL: Unable to read time slot AJAX client.\n");
    exit(1);
}

if ($page === false) {
    fwrite(STDERR, "FAIL: Unable to read time slot page script.\n");
    exit(1);
}

if ($view === false) {
    fwrite(STDERR, "FAIL: Unable to read time slot view.\n");
    exit(1);
}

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

assertPass(
    str_contains($client, 'App.Core.Ajax'),
    'Time slot AJAX client uses the shared AJAX layer.'
);

assertPass(
    str_contains($page, 'App.Core.Response'),
    'Time slot AJAX implementation uses shared response handling.'
);

assertPass(
    str_contains($client, 'dataset.apiUrl')
        && str_contains($view, 'apiUrl')
        && str_contains($view, '/api/time-slots'),
    'Time slot API endpoint is configured.'
);

assertPass(
    preg_match('/\.get\s*\(/', $client) === 1,
    'Time slot client supports GET requests.'
);

assertPass(
    preg_match('/\.post\s*\(/', $client) === 1,
    'Time slot client supports POST requests.'
);

assertPass(
    preg_match('/\.put\s*\(/', $client) === 1,
    'Time slot client supports PUT requests.'
);

assertPass(
    preg_match('/\.delete\s*\(/', $client) === 1,
    'Time slot client supports DELETE requests.'
);

assertPass(
    preg_match('/\.patch\s*\(/', $client) === 1,
    'Time slot client supports PATCH requests.'
);

assertPass(
    str_contains($client, '/activate'),
    'Time slot activation endpoint is configured.'
);

assertPass(
    str_contains($client, '/deactivate'),
    'Time slot deactivation endpoint is configured.'
);

assertPass(
    str_contains($page, 'timeSlotsPage'),
    'Time slot page initializes the time slot interface.'
);

assertPass(
    str_contains($page, 'time-slot-table-body'),
    'Time slot page renders the table body.'
);

assertPass(
    str_contains($page, 'time-slot-pagination'),
    'Time slot page renders pagination.'
);

assertPass(
    str_contains($page, 'timeSlotModal'),
    'Time slot page uses the management modal.'
);

assertPass(
    str_contains($page, 'time-slot-form'),
    'Time slot page handles the form.'
);

assertPass(
    str_contains($page, 'escapeHtml'),
    'Time slot page escapes dynamic HTML.'
);

if ($failed) {
    exit(1);
}

echo "PASS: Time slot AJAX tests completed.\n";