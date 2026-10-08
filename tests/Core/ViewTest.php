<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\View;

$viewsPath = dirname(__DIR__, 2) . '/resources/views';

$view = new View($viewsPath);

$home = $view->render('home/index');

if (
    !str_contains(
        $home,
        'Campus resource booking made simple.'
    )
) {
    throw new RuntimeException(
        'FAIL: home/index view was not rendered correctly.'
    );
}

$locations = $view->render(
    'locations/index',
    [
        'title' => 'Locations',
        'baseUrl' => '',
    ]
);

if (
    !str_contains(
        $locations,
        'Manage campus locations used by bookable resources.'
    )
) {
    throw new RuntimeException(
        'FAIL: locations/index view was not rendered correctly.'
    );
}

$resourceTypes = $view->render(
    'resource-types/index',
    [
        'title' => 'Resource Types',
        'baseUrl' => '',
    ]
);

if (
    !str_contains(
        $resourceTypes,
        'Manage the types of campus resources available for booking.'
    )
) {
    throw new RuntimeException(
        'FAIL: resource-types/index view was not rendered correctly.'
    );
}

echo "PASS: Feature view paths resolve correctly.\n";