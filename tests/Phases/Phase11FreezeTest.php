<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$requiredFiles = [
    'app/Models/TimeSlot.php',
    'app/Repositories/TimeSlotRepository.php',
    'app/Validators/TimeSlotValidator.php',
    'app/Policies/TimeSlotPolicy.php',
    'app/Services/TimeSlotService.php',
    'app/Controllers/TimeSlotController.php',
    'resources/views/admin/time-slots.php',
    'public/assets/js/pages/time-slots/time-slots.js',
    'public/assets/js/pages/time-slots/time-slots-page.js',
    'tests/Models/TimeSlotTest.php',
    'tests/Repositories/TimeSlotRepositoryTest.php',
    'tests/Validators/TimeSlotValidatorTest.php',
    'tests/Policies/TimeSlotPolicyTest.php',
    'tests/Services/TimeSlotServiceTest.php',
    'tests/API/TimeSlotApiContractTest.php',
    'tests/Assets/TimeSlotAjaxTest.php',
    'tests/Integration/TimeSlotIntegrationTest.php',
];

$failed = false;

/**
 * Assert that a condition passes.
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

foreach ($requiredFiles as $file) {
    assertPass(
        is_file($root . '/' . $file),
        "Phase 11 file exists: {$file}"
    );
}

$phpFiles = [
    'app/Models/TimeSlot.php',
    'app/Repositories/TimeSlotRepository.php',
    'app/Validators/TimeSlotValidator.php',
    'app/Policies/TimeSlotPolicy.php',
    'app/Services/TimeSlotService.php',
    'app/Controllers/TimeSlotController.php',
    'tests/Models/TimeSlotTest.php',
    'tests/Repositories/TimeSlotRepositoryTest.php',
    'tests/Validators/TimeSlotValidatorTest.php',
    'tests/Policies/TimeSlotPolicyTest.php',
    'tests/Services/TimeSlotServiceTest.php',
    'tests/API/TimeSlotApiContractTest.php',
    'tests/Assets/TimeSlotAjaxTest.php',
    'tests/Integration/TimeSlotIntegrationTest.php',
];

foreach ($phpFiles as $file) {
    $path = $root . '/' . $file;

    if (!is_file($path)) {
        continue;
    }

    $output = [];
    $exitCode = 0;

    exec(
        'php -l ' . escapeshellarg($path) . ' 2>&1',
        $output,
        $exitCode
    );

    assertPass(
        $exitCode === 0,
        "PHP syntax valid: {$file}"
    );
}

$sqlPath = $root . '/database/schema.sql';

if (is_file($sqlPath)) {
    $schema = file_get_contents($sqlPath);

    assertPass(
        $schema !== false
            && preg_match(
                '/CREATE\s+TABLE\s+time_slots/i',
                $schema
            ) === 1,
        'Phase 11 database contract exists.'
    );
} else {
    assertPass(
        false,
        'Phase 11 database contract exists.'
    );
}

$viewPath = $root . '/resources/views/admin/time-slots.php';
$view = is_file($viewPath)
    ? file_get_contents($viewPath)
    : false;

assertPass(
    $view !== false
        && str_contains($view, 'timeSlotsPage')
        && str_contains($view, 'data-api-url'),
    'Phase 11 view exposes the time slot page contract.'
);

$clientPath = $root . '/public/assets/js/pages/time-slots/time-slots.js';
$client = is_file($clientPath)
    ? file_get_contents($clientPath)
    : false;

assertPass(
    $client !== false
        && str_contains($client, 'App.Core.Ajax')
        && str_contains($client, 'getApiBase')
        && str_contains($client, 'activate')
        && str_contains($client, 'deactivate'),
    'Phase 11 AJAX client contract exists.'
);

$pagePath = $root . '/public/assets/js/pages/time-slots/time-slots-page.js';
$page = is_file($pagePath)
    ? file_get_contents($pagePath)
    : false;

assertPass(
    $page !== false
        && str_contains($page, 'App.Core.Response')
        && str_contains($page, 'time-slot-table-body')
        && str_contains($page, 'time-slot-pagination')
        && str_contains($page, 'timeSlotModal'),
    'Phase 11 AJAX page contract exists.'
);

$routesPath = $root . '/routes/api.php';
$routes = is_file($routesPath)
    ? file_get_contents($routesPath)
    : false;

assertPass(
    $routes !== false
        && str_contains($routes, 'TimeSlotController')
        && preg_match(
            '/time-slots/',
            $routes
        ) === 1,
    'Phase 11 API route contract exists.'
);

$webRoutesPath = $root . '/routes/web.php';
$webRoutes = is_file($webRoutesPath)
    ? file_get_contents($webRoutesPath)
    : false;

assertPass(
    $webRoutes !== false
        && str_contains($webRoutes, '/time-slots')
        && str_contains($webRoutes, 'timeSlots'),
    'Phase 11 web route contract exists.'
);

if ($failed) {
    echo "FAIL: Phase 11 freeze failed.\n";
    exit(1);
}

echo "PASS: Phase 11 freeze completed.\n";