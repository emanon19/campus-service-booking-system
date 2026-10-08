<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

$routesPath =
    $root . '/routes/api.php';

$controllerPath =
    $root . '/app/Controllers/TimeSlotController.php';

$routesSource = file_get_contents($routesPath);
$controllerSource = file_get_contents($controllerPath);

if (
    $routesSource === false
    || $controllerSource === false
) {
    fwrite(
        STDERR,
        "FAIL: Could not read Time Slot API sources.\n"
    );
    exit(1);
}

$assertions = [
    [
        str_contains($routesSource, 'timeSlotController'),
        'Time slot API routes use TimeSlotController.',
    ],
    [
        preg_match(
            '/->get\(\s*[\'"]\/?time-slots[\'"]/s',
            $routesSource
        ) === 1
        || str_contains(
            $routesSource,
            '/api/time-slots'
        ),
        'Time slot API base GET route exists.',
    ],
    [
        str_contains(
            $routesSource,
            'time-slots/{id}'
        )
        || str_contains(
            $routesSource,
            'time-slots/{'
        ),
        'Time slot API ID route exists.',
    ],
    [
        str_contains(
            $routesSource,
            'TimeSlotController'
        )
        || str_contains(
            $routesSource,
            '$timeSlotController'
        ),
        'Time slot API routes reference TimeSlotController.',
    ],
    [
        str_contains(
            $routesSource,
            'authMiddleware'
        ),
        'Time slot API routes use authentication middleware.',
    ],
    [
        str_contains(
            $routesSource,
            'csrfMiddleware'
        ),
        'Time slot mutating routes use CSRF middleware.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function index('
        ),
        'Controller exposes index endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function show('
        ),
        'Controller exposes show endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function store('
        ),
        'Controller exposes store endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function update('
        ),
        'Controller exposes update endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function destroy('
        ),
        'Controller exposes destroy endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function activate('
        ),
        'Controller exposes activate endpoint.',
    ],
    [
        str_contains(
            $controllerSource,
            'public function deactivate('
        ),
        'Controller exposes deactivate endpoint.',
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

echo "PASS: Time Slot API contract tests completed.\n";