<?php

declare(strict_types=1);

$results = [];

function checkLocationJavaScript(
    bool $condition,
    string $message
): void {
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

$projectRoot = dirname(__DIR__, 2);

$ajaxFile = $projectRoot
    . '/public/assets/js/pages/resources/locations.js';

$uiFile = $projectRoot
    . '/public/assets/js/pages/resources/locations-ui.js';

$viewFile = $projectRoot
    . '/resources/views/pages/locations.php';

$viewControllerFile = $projectRoot
    . '/app/Controllers/ViewController.php';

$cssFile = $projectRoot
    . '/public/assets/css/locations.css';

checkLocationJavaScript(
    is_file($ajaxFile),
    'Location AJAX client exists.'
);

checkLocationJavaScript(
    is_file($uiFile),
    'Location UI script exists.'
);

checkLocationJavaScript(
    is_file($viewFile),
    'Location management view exists.'
);

checkLocationJavaScript(
    is_file($viewControllerFile),
    'ViewController exists.'
);

checkLocationJavaScript(
    is_file($cssFile),
    'Location stylesheet exists.'
);

$ajaxSource = file_get_contents($ajaxFile);
$uiSource = file_get_contents($uiFile);
$viewSource = file_get_contents($viewFile);
$viewControllerSource = file_get_contents($viewControllerFile);
$cssSource = file_get_contents($cssFile);

checkLocationJavaScript(
    $ajaxSource !== false,
    'Location AJAX client can be read.'
);

checkLocationJavaScript(
    $uiSource !== false,
    'Location UI script can be read.'
);

checkLocationJavaScript(
    $viewSource !== false,
    'Location management view can be read.'
);

checkLocationJavaScript(
    $viewControllerSource !== false,
    'ViewController can be read.'
);

checkLocationJavaScript(
    $cssSource !== false,
    'Location stylesheet can be read.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, "API_BASE: '/api/locations'"),
    'Location AJAX client uses the correct API endpoint.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'list'),
    'Location AJAX client provides list operation.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'find'),
    'Location AJAX client provides find operation.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'create'),
    'Location AJAX client provides create operation.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'update'),
    'Location AJAX client provides update operation.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'activate'),
    'Location AJAX client provides activate operation.'
);

checkLocationJavaScript(
    str_contains($ajaxSource, 'deactivate'),
    'Location AJAX client provides deactivate operation.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'LocationsUI'),
    'Location UI module is registered.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'Locations.list'),
    'Location UI loads locations through the AJAX client.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'Locations.create'),
    'Location UI supports location creation.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'Locations.update'),
    'Location UI supports location updates.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'Locations.activate'),
    'Location UI supports location activation.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'Locations.deactivate'),
    'Location UI supports location deactivation.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationCreateButton'),
    'Location UI provides the create action.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationForm'),
    'Location UI provides the location form.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationTableBody'),
    'Location UI provides the location table.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationPagination'),
    'Location UI provides pagination.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationSearch'),
    'Location UI provides keyword filtering.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationBuilding'),
    'Location UI provides building filtering.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationFloor'),
    'Location UI provides floor filtering.'
);

checkLocationJavaScript(
    str_contains($uiSource, 'locationStatus'),
    'Location UI provides status filtering.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationsPage'),
    'Location page provides the required root element.'
);

checkLocationJavaScript(
    str_contains($viewSource, '/api/locations'),
    'Location page exposes the correct API URL.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationModal'),
    'Location page provides the location modal.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationName'),
    'Location form provides the name field.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationBuilding'),
    'Location form provides the building field.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationFloor'),
    'Location form provides the floor field.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationRoomNumber'),
    'Location form provides the room number field.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationDescription'),
    'Location form provides the description field.'
);

checkLocationJavaScript(
    str_contains($viewSource, 'locationIsActive'),
    'Location form provides the active status field.'
);

checkLocationJavaScript(
    str_contains($viewControllerSource, "'assets/js/pages/resources/locations.js'"),
    'ViewController registers the Location AJAX client.'
);

checkLocationJavaScript(
    str_contains($viewControllerSource, "'assets/js/pages/resources/locations-ui.js'"),
    'ViewController registers the Location UI script.'
);

checkLocationJavaScript(
    str_contains($viewControllerSource, "'assets/css/locations.css'"),
    'ViewController registers the Location stylesheet.'
);

checkLocationJavaScript(
    str_contains($cssSource, '.locations-page'),
    'Location stylesheet defines the page container.'
);

checkLocationJavaScript(
    str_contains($cssSource, '@media'),
    'Location stylesheet includes responsive behavior.'
);

foreach ($results as $message) {
    echo "PASS: {$message}" . PHP_EOL;
}

echo PHP_EOL;
echo "All Location UI tests passed." . PHP_EOL;