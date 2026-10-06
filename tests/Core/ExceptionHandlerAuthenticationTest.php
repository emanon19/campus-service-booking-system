<?php

declare(strict_types=1);

use App\Core\ExceptionHandler;
use App\Core\Request;
use App\Exceptions\AuthenticationException;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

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
    $handler = new ExceptionHandler();

    /*
     * Test JSON/API authentication errors.
     */
    $jsonRequest = new Request(
        query: [],
        body: [],
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/api/protected',
            'HTTP_ACCEPT' => 'application/json',
        ],
        files: []
    );

    $exception = new AuthenticationException(
        'Authentication is required.',
        'AUTHENTICATION_REQUIRED'
    );

    $response = $handler->handle(
        $exception,
        $jsonRequest
    );

    check(
        $response->statusCode() === 401,
        'Authentication exception produces HTTP 401.'
    );

    check(
        $response->headers()['Content-Type']
            === 'application/json; charset=UTF-8',
        'Authentication exception produces a JSON response.'
    );

    $payload = json_decode(
        (string) $response->content(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    check(
        $payload['success'] === false,
        'Authentication response has success=false.'
    );

    check(
        $payload['error']['code']
            === 'AUTHENTICATION_REQUIRED',
        'Authentication response contains the correct error code.'
    );

    check(
        $payload['error']['message']
            === 'Authentication is required.',
        'Authentication response contains the exception message.'
    );

    check(
        $payload['error']['details'] === [],
        'Authentication response contains empty error details.'
    );

    /*
     * Test browser/HTML authentication errors.
     */
    $htmlRequest = new Request(
        query: [],
        body: [],
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/protected',
            'HTTP_ACCEPT' => 'text/html',
        ],
        files: []
    );

    $htmlResponse = $handler->handle(
        $exception,
        $htmlRequest
    );

    check(
        $htmlResponse->statusCode() === 401,
        'Browser authentication error produces HTTP 401.'
    );

    check(
        $htmlResponse->headers()['Content-Type']
            === 'text/html; charset=UTF-8',
        'Browser authentication error produces an HTML response.'
    );

    check(
        str_contains(
            (string) $htmlResponse->content(),
            'Authentication is required.'
        ),
        'Browser authentication error contains the error message.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.18 Authentication Error Handling tests passed."
        . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}