<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Controllers\ViewController;
use App\Core\Application;
use App\Core\Request;

$app = Application::getInstance();
$app->boot();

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
    $request = new Request(
        query: [],
        body: [],
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/login',
            'SCRIPT_NAME' => '/index.php',
        ],
        files: []
    );

    $controller = new ViewController();

    $response = $controller->login($request);

    check(
        $response->statusCode() === 200,
        'Login page returns HTTP 200.'
    );

    check(
        $response->headers()['Content-Type']
            === 'text/html; charset=UTF-8',
        'Login page returns HTML content type.'
    );

    $content = (string) $response->content();

    check(
        str_contains($content, '<form'),
        'Login page contains a form.'
    );

    check(
        str_contains($content, 'id="login-form"'),
        'Login page contains the login form.'
    );

    check(
        str_contains($content, 'name="email"'),
        'Login page contains the email field.'
    );

    check(
        str_contains($content, 'name="password"'),
        'Login page contains the password field.'
    );

    check(
        str_contains($content, '/api/auth/login'),
        'Login form targets the authentication API.'
    );

    check(
        str_contains($content, 'id="login-submit"'),
        'Login page contains the submit button.'
    );

    check(
        str_contains($content, 'Campus Booking'),
        'Login page contains the application name.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.13 Login page tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}