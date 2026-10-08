<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$projectRoot = dirname(__DIR__, 2);
$viewsPath = $projectRoot . '/resources/views';

$requiredViews = [
    'home/index.php',
    'locations/index.php',
    'resource-types/index.php',
    'resources/index.php',
    'resources/form.php',
    'resources/show.php',
];

foreach ($requiredViews as $view) {
    $viewPath = $viewsPath . '/' . $view;

    if (!is_file($viewPath)) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Required view [%s] does not exist.',
                $view
            )
        );
    }
}

$forbiddenPaths = [
    'pages/home.php',
    'pages/locations.php',
    'pages/resource-types.php',
];

foreach ($forbiddenPaths as $view) {
    $viewPath = $viewsPath . '/' . $view;

    if (is_file($viewPath)) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Legacy view [%s] still exists.',
                $view
            )
        );
    }
}

$view = new App\Core\View($viewsPath);

$viewData = [
    'title' => 'Campus Service Booking System',
    'baseUrl' => '',
    'csrfToken' => null,
];

$renderedViews = [
    'home/index',
    'locations/index',
    'resource-types/index',
    'resources/index',
    'resources/form',
    'resources/show',
];

foreach ($renderedViews as $viewName) {
    try {
        $view->render(
            $viewName,
            $viewData
        );
    } catch (Throwable $exception) {
        throw new RuntimeException(
            sprintf(
                'FAIL: View [%s] could not be rendered: %s',
                $viewName,
                $exception->getMessage()
            ),
            0,
            $exception
        );
    }
}

$viewControllerPath =
    $projectRoot . '/app/Controllers/ViewController.php';

$viewController = file_get_contents(
    $viewControllerPath
);

if ($viewController === false) {
    throw new RuntimeException(
        'FAIL: Unable to read ViewController.php.'
    );
}

$expectedControllerViews = [
    'home/index',
    'locations/index',
    'resource-types/index',
    'resources/index',
    'resources/form',
    'resources/show',
];

foreach ($expectedControllerViews as $viewName) {
    if (!str_contains($viewController, "'{$viewName}'")) {
        throw new RuntimeException(
            sprintf(
                'FAIL: ViewController does not reference [%s].',
                $viewName
            )
        );
    }
}

$legacyControllerViews = [
    "'pages/home'",
    "'pages/locations'",
    "'pages/resource-types'",
];

foreach ($legacyControllerViews as $viewName) {
    if (str_contains($viewController, $viewName)) {
        throw new RuntimeException(
            sprintf(
                'FAIL: ViewController still references legacy view [%s].',
                $viewName
            )
        );
    }
}

echo "PASS: Feature view architecture and rendering paths are valid.\n";