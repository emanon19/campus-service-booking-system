<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\ResourceController;
use App\Middleware\AuthMiddleware;

$failures = [];

/**
 * Assert a condition is true.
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
 * Assert that a class exists.
 *
 * @param string $class
 * @param string $message
 * @return void
 */
function assertClassExists(
    string $class,
    string $message
): void {
    assertTrue(
        class_exists($class),
        $message
    );
}

/**
 * Assert that a class method exists.
 *
 * @param string $class
 * @param string $method
 * @param string $message
 * @return void
 */
function assertMethodExists(
    string $class,
    string $method,
    string $message
): void {
    assertTrue(
        method_exists($class, $method),
        $message
    );
}

/**
 * Assert that the application route definitions contain the expected
 * resource API contract and authentication middleware.
 *
 * @param string $projectRoot Project root directory.
 * @return void
 */
function assertResourceRoutes(
    string $projectRoot
): void {
    $routeFiles = [
        $projectRoot . '/routes/api.php',
        $projectRoot . '/routes/web.php',
        $projectRoot . '/app/Core/Router.php',
        $projectRoot . '/public/index.php',
    ];

    $contents = '';

    foreach ($routeFiles as $routeFile) {
        if (is_file($routeFile)) {
            $contents .= PHP_EOL . file_get_contents($routeFile);
        }
    }

    assertTrue(
        $contents !== '',
        'Resource API route definitions are discoverable.'
    );

    $routes = [
        'GET /api/resources' => [
            'GET',
            '/api/resources',
        ],
        'GET /api/resources/{id}' => [
            'GET',
            '/api/resources/{id}',
        ],
        'POST /api/resources' => [
            'POST',
            '/api/resources',
        ],
        'PUT /api/resources/{id}' => [
            'PUT',
            '/api/resources/{id}',
        ],
        'DELETE /api/resources/{id}' => [
            'DELETE',
            '/api/resources/{id}',
        ],
        'PATCH /api/resources/{id}/deactivate' => [
            'PATCH',
            '/api/resources/{id}/deactivate',
        ],
        'PATCH /api/resources/{id}/activate' => [
            'PATCH',
            '/api/resources/{id}/activate',
        ],
    ];

    foreach ($routes as $name => [$method, $path]) {
        $hasMethod = str_contains(
            $contents,
            "'" . $method . "'"
        ) || str_contains(
            $contents,
            '"' . $method . '"'
        ) || str_contains(
            strtoupper($contents),
            strtoupper($method)
        );

        $normalizedPath = str_replace(
            '{id}',
            '',
            $path
        );

        $hasPath = str_contains(
            $contents,
            $path
        ) || (
            $normalizedPath !== $path
            && str_contains($contents, $normalizedPath)
        );

        assertTrue(
            $hasMethod && $hasPath,
            "Resource route exists: {$name}"
        );
    }

    assertTrue(
        str_contains($contents, 'AuthMiddleware'),
        'Resource API routes use AuthMiddleware.'
    );
}

/**
 * Run a test case.
 *
 * @param string $name Test name.
 * @param callable(): void $test Test callback.
 * @return void
 */
function runTest(
    string $name,
    callable $test
): void {
    try {
        $test();
    } catch (Throwable $exception) {
        global $failures;

        $failures[] = $name . ': ' . $exception->getMessage();

        echo 'FAIL: ' . $name . PHP_EOL;
        echo '      ' . $exception->getMessage() . PHP_EOL;
    }
}

runTest(
    'ResourceController exists',
    static function (): void {
        assertClassExists(
            ResourceController::class,
            'ResourceController exists.'
        );
    }
);

runTest(
    'AuthMiddleware exists',
    static function (): void {
        assertClassExists(
            AuthMiddleware::class,
            'AuthMiddleware exists.'
        );
    }
);

runTest(
    'ResourceController exposes index action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'index',
            'ResourceController exposes index action.'
        );
    }
);

runTest(
    'ResourceController exposes show action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'show',
            'ResourceController exposes show action.'
        );
    }
);

runTest(
    'ResourceController exposes store action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'store',
            'ResourceController exposes store action.'
        );
    }
);

runTest(
    'ResourceController exposes update action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'update',
            'ResourceController exposes update action.'
        );
    }
);

runTest(
    'ResourceController exposes destroy action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'destroy',
            'ResourceController exposes destroy action.'
        );
    }
);

runTest(
    'ResourceController exposes deactivate action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'deactivate',
            'ResourceController exposes deactivate action.'
        );
    }
);

runTest(
    'ResourceController exposes activate action',
    static function (): void {
        assertMethodExists(
            ResourceController::class,
            'activate',
            'ResourceController exposes activate action.'
        );
    }
);

runTest(
    'Resource API routes are authenticated',
    static function (): void {
        assertResourceRoutes(
            dirname(__DIR__, 2)
        );
    }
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