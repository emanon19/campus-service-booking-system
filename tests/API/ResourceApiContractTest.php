<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\ResourceController;
use App\Middleware\AuthMiddleware;
use ReflectionClass;

$failures = [];

/**
 * Assert that a condition is true.
 *
 * @param bool $condition
 * @param string $message
 * @return void
 */
function assertTrue(
    bool $condition,
    string $message
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$message}" . PHP_EOL;
        return;
    }

    $failures[] = $message;
    echo "FAIL: {$message}" . PHP_EOL;
}

/**
 * Assert that a public controller method exists.
 *
 * @param ReflectionClass $reflection
 * @param string $method
 * @param string $message
 * @return void
 */
function assertPublicControllerMethod(
    ReflectionClass $reflection,
    string $method,
    string $message
): void {
    if (!$reflection->hasMethod($method)) {
        assertTrue(false, $message);
        return;
    }

    $reflectionMethod = $reflection->getMethod($method);

    assertTrue(
        $reflectionMethod->isPublic()
        && !$reflectionMethod->isStatic(),
        $message
    );
}

/**
 * Find project route files.
 *
 * @return array<int, string>
 */
function findRouteFiles(): array
{
    $root = dirname(__DIR__, 2);

    $directories = [
        $root . '/routes',
        $root . '/app/Routes',
    ];

    $files = [];

    foreach ($directories as $directory) {
        if (!is_dir($directory)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if (
                $file->isFile()
                && $file->getExtension() === 'php'
            ) {
                $files[] = $file->getPathname();
            }
        }
    }

    return array_values(array_unique($files));
}

/**
 * Read all route file contents.
 *
 * @param array<int, string> $files
 * @return string
 */
function getRouteSource(
    array $files
): string {
    $source = '';

    foreach ($files as $file) {
        $content = file_get_contents($file);

        if ($content !== false) {
            $source .= PHP_EOL . $content;
        }
    }

    return $source;
}

assertTrue(
    class_exists(ResourceController::class),
    'ResourceController exists.'
);

assertTrue(
    class_exists(AuthMiddleware::class),
    'AuthMiddleware exists.'
);

$controllerReflection = new ReflectionClass(
    ResourceController::class
);

$controllerMethods = [
    'index',
    'show',
    'store',
    'update',
    'destroy',
    'deactivate',
    'activate',
];

foreach ($controllerMethods as $method) {
    assertPublicControllerMethod(
        $controllerReflection,
        $method,
        sprintf(
            'ResourceController::%s is public and non-static.',
            $method
        )
    );
}

$routeFiles = findRouteFiles();

assertTrue(
    $routeFiles !== [],
    'Resource route files are discoverable.'
);

$routeSource = getRouteSource($routeFiles);

$resourceRoutes = [
    '/api/resources',
    '/api/resources/{id}',
    '/api/resources/{id}/deactivate',
    '/api/resources/{id}/activate',
];

foreach ($resourceRoutes as $route) {
    assertTrue(
        str_contains($routeSource, $route),
        sprintf(
            'Resource route "%s" is defined.',
            $route
        )
    );
}

assertTrue(
    str_contains(
        $routeSource,
        'ResourceController::class'
    )
    || str_contains(
        $routeSource,
        'ResourceController'
    ),
    'Resource routes reference ResourceController.'
);

assertTrue(
    str_contains(
        $routeSource,
        'AuthMiddleware'
    ),
    'Resource routes reference AuthMiddleware.'
);

if ($failures !== []) {
    echo PHP_EOL;
    echo 'TEST FAILURES: ' . count($failures) . PHP_EOL;

    foreach ($failures as $index => $failure) {
        echo ($index + 1) . '. ' . $failure . PHP_EOL;
    }

    exit(1);
}

echo PHP_EOL;
echo 'ALL TESTS PASSED' . PHP_EOL;