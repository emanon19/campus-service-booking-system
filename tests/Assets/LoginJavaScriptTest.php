<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$loginScript =
    $projectRoot
    . '/public/assets/js/pages/auth/login.js';

$appScript =
    $projectRoot
    . '/public/assets/js/app.js';

$results = [];

function check(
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

try {
    check(
        is_file($loginScript),
        'Login JavaScript file exists.'
    );

    check(
        is_file($appScript),
        'Application JavaScript file exists.'
    );

    $loginContent =
        file_get_contents($loginScript);

    $appContent =
        file_get_contents($appScript);

    check(
        is_string($loginContent),
        'Login JavaScript can be read.'
    );

    check(
        is_string($appContent),
        'Application JavaScript can be read.'
    );

    check(
        str_contains(
            $loginContent,
            'App.Core.Ajax.post'
        ),
        'Login uses the shared AJAX POST helper.'
    );

    check(
        str_contains(
            $loginContent,
            'App.Core.Response.handle'
        ),
        'Login uses the shared response handler.'
    );

    check(
        str_contains(
            $loginContent,
            'getValidationErrors'
        ),
        'Login handles validation errors.'
    );

    check(
        str_contains(
            $loginContent,
            'authentication:'
        ),
        'Login handles authentication errors.'
    );

    check(
        str_contains(
            $loginContent,
            'setLoading'
        ),
        'Login manages submit loading state.'
    );

    check(
        str_contains(
            $loginContent,
            'event.preventDefault()'
        ),
        'Login prevents normal form submission.'
    );

    check(
        str_contains(
            $appContent,
            'App.Pages.Auth.Login.init'
        ),
        'Application bootstrap initializes the login page.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.14 Login AJAX tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}