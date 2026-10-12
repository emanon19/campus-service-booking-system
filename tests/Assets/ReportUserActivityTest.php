<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$viewPath = $projectRoot . '/resources/views/reports/index.php';
$scriptPath = $projectRoot . '/public/assets/js/pages/reports/reports.js';

function assertReportUserActivity(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }

    fwrite(STDOUT, "PASS: {$message}" . PHP_EOL);
}

assertReportUserActivity(is_file($viewPath), 'Reports view exists.');
assertReportUserActivity(is_file($scriptPath), 'Reports JavaScript exists.');

$view = file_get_contents($viewPath);
$script = file_get_contents($scriptPath);

assertReportUserActivity(
    is_string($view) && str_contains($view, "'user_activity' => 'User Activity'"),
    'User Activity is available in the report type dropdown.'
);

assertReportUserActivity(
    is_string($script) && str_contains($script, "'user_activity'"),
    'JavaScript recognizes the user_activity report type.'
);

assertReportUserActivity(
    is_string($script) && str_contains($script, 'total_activities'),
    'User activity total metric is supported.'
);

assertReportUserActivity(
    is_string($script) && str_contains($script, 'unique_users'),
    'Unique user metric is supported.'
);

assertReportUserActivity(
    is_string($script) && str_contains($script, 'unique_actions'),
    'Unique action metric is supported.'
);

assertReportUserActivity(
    is_string($script) && str_contains($script, 'updateFilterAvailability'),
    'Report-specific filter availability is handled.'
);

fwrite(STDOUT, 'All User Activity report UI tests passed.' . PHP_EOL);
