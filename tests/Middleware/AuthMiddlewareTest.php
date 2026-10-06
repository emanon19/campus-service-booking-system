<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Middleware\AuthMiddleware;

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
    $middleware = new AuthMiddleware();

    $request = new Request(
        query: [],
        body: [],
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/protected',
        ],
        files: []
    );

    Session::start();
    Session::clear();

    $unauthenticatedExceptionThrown = false;

    try {
        $middleware->handle(
            $request,
            static function (
                Request $request
            ): string {
                return 'next';
            }
        );
    } catch (AuthenticationException $exception) {
        $unauthenticatedExceptionThrown = true;

        check(
            $exception->errorCode()
                === 'AUTHENTICATION_REQUIRED',
            'Unauthenticated request returns AUTHENTICATION_REQUIRED.'
        );

        check(
            $exception->statusCode() === 401,
            'Unauthenticated request returns HTTP 401.'
        );
    }

    check(
        $unauthenticatedExceptionThrown,
        'Unauthenticated request is rejected by AuthMiddleware.'
    );

    Session::put(
        'auth.user_id',
        123
    );

    $nextCalled = false;

    $result = $middleware->handle(
        $request,
        static function (
            Request $request
        ) use (
            &$nextCalled
        ): string {
            $nextCalled = true;

            return 'authorized';
        }
    );

    check(
        $nextCalled,
        'Authenticated request reaches the next handler.'
    );

    check(
        $result === 'authorized',
        'AuthMiddleware returns the next handler result.'
    );

    Session::destroy();

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.17 AuthMiddleware tests passed."
        . PHP_EOL;
} catch (Throwable $exception) {
    Session::destroy();

    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}