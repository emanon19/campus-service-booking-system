<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$viewControllerPath =
    $root . '/app/Controllers/ViewController.php';

$webRoutesPath =
    $root . '/routes/web.php';

$timeSlotControllerPath =
    $root . '/app/Controllers/TimeSlotController.php';

$publicIndexPath =
    $root . '/public/index.php';

$viewSource = file_get_contents($viewControllerPath);
$routesSource = file_get_contents($webRoutesPath);
$controllerSource = file_get_contents($timeSlotControllerPath);
$indexSource = file_get_contents($publicIndexPath);

if (
    $viewSource === false
    || $routesSource === false
    || $controllerSource === false
    || $indexSource === false
) {
    fwrite(
        STDERR,
        "FAIL: Could not read integration source files.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains(
            $viewSource,
            'public function timeSlots('
        ),
        'ViewController exposes timeSlots().',
    ],
    [
        str_contains(
            $viewSource,
            "'admin/time-slots'"
        ),
        'Time slot view is rendered from admin/time-slots.',
    ],
    [
        str_contains(
            $viewSource,
            "'assets/js/pages/time-slots/time-slots.js'"
        ),
        'Time slot AJAX script is registered.',
    ],
    [
        str_contains(
            $viewSource,
            "'assets/js/pages/time-slots/time-slots-page.js'"
        ),
        'Time slot page script is registered.',
    ],
    [
        str_contains(
            $viewSource,
            "'apiUrl' => \$baseUrl . '/api/time-slots'"
        ),
        'Time slot API URL is passed to the view.',
    ],
    [
        str_contains(
            $routesSource,
            "'/time-slots'"
        ),
        'Time slot web route is registered.',
    ],
    [
        str_contains(
            $routesSource,
            '$viewController->timeSlots($request)'
        ),
        'Time slot route delegates to ViewController.',
    ],
    [
        preg_match(
            '/\$router->get\(\s*'
            . "'\/time-slots'"
            . '\s*,\s*'
            . 'function\s*\(\s*Request\s+\$request\s*\)'
            . '\s*use\s*\(\$viewController\)'
            . '\s*:\s*Response/s',
            $routesSource
        ) === 1,
        'Time slot route uses the expected GET route structure.',
    ],
    [
        str_contains(
            $controllerSource,
            'use App\Support\SearchCriteria;'
        ),
        'TimeSlotController imports SearchCriteria.',
    ],
    [
        str_contains(
            $controllerSource,
            '$criteria = new SearchCriteria('
        ),
        'TimeSlotController converts query parameters to SearchCriteria.',
    ],
    [
        str_contains(
            $controllerSource,
            "'criteria' => \$criteria"
        ),
        'TimeSlotController passes SearchCriteria to the service.',
    ],
    [
        str_contains(
            $indexSource,
            'use App\Controllers\TimeSlotController;'
        ),
        'Application imports TimeSlotController.',
    ],
    [
        str_contains(
            $indexSource,
            '$timeSlotController = new TimeSlotController('
        ),
        'Application constructs TimeSlotController.',
    ],
    [
        str_contains(
            $indexSource,
            "require dirname(__DIR__) . '/routes/web.php'"
        ),
        'Application registers web routes.',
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

echo "PASS: Time slot integration is wired correctly.\n";