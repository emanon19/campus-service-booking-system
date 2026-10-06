<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\Middleware;

final class RouterMiddlewareTestMiddleware implements Middleware
{
    private bool $executed = false;

    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $this->executed = true;

        return $next($request);
    }

    public function wasExecuted(): bool
    {
        return $this->executed;
    }
}

function routerMiddlewareTestAssert(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new \RuntimeException(
            'FAIL: ' . $message
        );
    }

    echo 'PASS: ' . $message . PHP_EOL;
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
$requestUri = $_SERVER['REQUEST_URI'] ?? null;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/router-middleware-test/123';

try {
    $middleware = new RouterMiddlewareTestMiddleware();

    $router = new Router();

    $router->get(
        '/router-middleware-test/{id}',
        function (
            Request $request,
            string $id
        ): Response {
            return Response::json([
                'success' => true,
                'id' => $id,
            ]);
        },
        [$middleware]
    );

    $request = new Request();

    $response = $router->dispatch(
        $request
    );

    $payload = json_decode(
        (string) $response->content(),
        true
    );

    routerMiddlewareTestAssert(
        $middleware->wasExecuted(),
        'Router executes Middleware interface instances.'
    );

    routerMiddlewareTestAssert(
        $response->statusCode() === 200,
        'Middleware-protected route returns handler response.'
    );

    routerMiddlewareTestAssert(
        is_array($payload)
        && ($payload['data']['id'] ?? null) === '123',
        'Route parameters remain available to the handler.'
    );
} finally {
    if ($requestMethod === null) {
        unset($_SERVER['REQUEST_METHOD']);
    } else {
        $_SERVER['REQUEST_METHOD'] = $requestMethod;
    }

    if ($requestUri === null) {
        unset($_SERVER['REQUEST_URI']);
    } else {
        $_SERVER['REQUEST_URI'] = $requestUri;
    }
}