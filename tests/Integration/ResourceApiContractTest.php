<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

require_once $root . '/vendor/autoload.php';

/**
 * Assert that a string contains an expected value.
 *
 * @param string $needle Expected value.
 * @param string $haystack Source content.
 * @param string $message Assertion message.
 * @return void
 */
function assertContains(
    string $needle,
    string $haystack,
    string $message
): void {
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException(
            sprintf(
                '%s: %s',
                $message,
                $needle
            )
        );
    }

    echo "PASS: {$message}" . PHP_EOL;
}

/**
 * Read a project file.
 *
 * @param string $path Relative project path.
 * @return string File contents.
 */
function readProjectFile(string $path): string
{
    $fullPath = dirname(__DIR__, 2)
        . DIRECTORY_SEPARATOR
        . $path;

    if (!is_file($fullPath)) {
        throw new RuntimeException(
            sprintf(
                'Required project file does not exist: %s',
                $path
            )
        );
    }

    $contents = file_get_contents($fullPath);

    if ($contents === false) {
        throw new RuntimeException(
            sprintf(
                'Unable to read project file: %s',
                $path
            )
        );
    }

    return $contents;
}

$routes = readProjectFile('routes/api.php');

$bootstrap = readProjectFile('public/index.php');

$ajax = readProjectFile(
    'public/assets/js/pages/resources/resources.js'
);

/*
 * Resource API routes.
 */
$resourceRoutes = [
    '/api/resources',
    '/api/resources/{id}',
    '/api/resources/{id}/deactivate',
];

foreach ($resourceRoutes as $route) {
    assertContains(
        $route,
        $routes,
        sprintf(
            "Resource API route exists: '%s'",
            $route
        )
    );
}

/*
 * Resource controller actions.
 *
 * Build the expected source literally so PHP does not
 * interpolate $resourceController.
 */
$controllerVariable = '$resourceController';

$routeActions = [
    'index',
    'show',
    'store',
    'update',
    'destroy',
    'deactivate',
];

foreach ($routeActions as $action) {
    $routeAction = sprintf(
        '[%s, \'%s\']',
        $controllerVariable,
        $action
    );

    assertContains(
        $routeAction,
        $routes,
        sprintf(
            'Resource API controller action is registered: %s',
            $routeAction
        )
    );
}

/*
 * Authentication middleware.
 */
assertContains(
    '[$authMiddleware]',
    $routes,
    'Resource API routes use authentication middleware.'
);

/*
 * HTTP methods.
 */
$httpMethods = [
    '->get(',
    '->post(',
    '->put(',
    '->delete(',
    '->patch(',
];

foreach ($httpMethods as $method) {
    assertContains(
        $method,
        $routes,
        sprintf(
            'Resource API HTTP method is registered: %s',
            $method
        )
    );
}

/*
 * Application bootstrap imports.
 */
$bootstrapImports = [
    'use App\Controllers\ResourceController;',
    'use App\Policies\ResourcePolicy;',
    'use App\Repositories\ResourceRepository;',
    'use App\Services\ResourceService;',
    'use App\Validators\ResourceValidator;',
];

foreach ($bootstrapImports as $import) {
    assertContains(
        $import,
        $bootstrap,
        sprintf(
            'Resource dependency is imported: %s',
            $import
        )
    );
}

/*
 * Application bootstrap dependency initialization.
 */
$bootstrapInitializations = [
    '$resourceRepository = new ResourceRepository();',
    '$resourceValidator = new ResourceValidator();',
    '$resourcePolicy = new ResourcePolicy(',
    '$resourceService = new ResourceService(',
    '$resourceController = new ResourceController(',
];

foreach ($bootstrapInitializations as $initialization) {
    assertContains(
        $initialization,
        $bootstrap,
        sprintf(
            'Resource dependency is initialized: %s',
            $initialization
        )
    );
}

/*
 * Resource controller registration in API bootstrap.
 */
assertContains(
    '$resourceController,',
    $bootstrap,
    'ResourceController is passed to the API route registrar.'
);

/*
 * Resource AJAX helper.
 */
assertContains(
    'deactivate: function (id)',
    $ajax,
    'Resource AJAX helper exposes deactivate operation.'
);

assertContains(
    "'PATCH'",
    $ajax,
    'Resource AJAX helper uses PATCH for deactivate.'
);

echo PHP_EOL;
echo "ALL TESTS PASSED" . PHP_EOL;