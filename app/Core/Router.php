<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     path: string,
     *     pattern: string,
     *     handler: callable,
     *     middleware: array<int, callable>
     * }>
     */
    private array $routes = [];

    /**
     * Register a GET route.
     */
    public function get(
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        return $this->add(
            'GET',
            $path,
            $handler,
            $middleware
        );
    }

    /**
     * Register a POST route.
     */
    public function post(
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        return $this->add(
            'POST',
            $path,
            $handler,
            $middleware
        );
    }

    /**
     * Register a PUT route.
     */
    public function put(
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        return $this->add(
            'PUT',
            $path,
            $handler,
            $middleware
        );
    }

    /**
     * Register a PATCH route.
     */
    public function patch(
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        return $this->add(
            'PATCH',
            $path,
            $handler,
            $middleware
        );
    }

    /**
     * Register a DELETE route.
     */
    public function delete(
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        return $this->add(
            'DELETE',
            $path,
            $handler,
            $middleware
        );
    }

    /**
     * Register a route for any supported HTTP method.
     */
    public function match(
        array $methods,
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        foreach ($methods as $method) {
            $this->add(
                strtoupper($method),
                $path,
                $handler,
                $middleware
            );
        }

        return $this;
    }

    /**
     * Register a route.
     */
    public function add(
        string $method,
        string $path,
        callable $handler,
        array $middleware = []
    ): self {
        $method = strtoupper(trim($method));

        if ($method === '') {
            throw new RuntimeException(
                'Route method cannot be empty.'
            );
        }

        $path = $this->normalizePath($path);

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $this->compilePattern($path),
            'handler' => $handler,
            'middleware' => array_values($middleware),
        ];

        return $this;
    }

    /**
     * Dispatch the request through the registered routes.
     */
    public function dispatch(
        Request $request
    ): Response {
        $path = $request->routePath();
        $method = $request->method();

        $methodMatched = false;

        foreach ($this->routes as $route) {
            $matches = [];

            if (
                preg_match(
                    $route['pattern'],
                    $path,
                    $matches
                ) !== 1
            ) {
                continue;
            }

            if ($route['method'] !== $method) {
                $methodMatched = true;
                continue;
            }

            $parameters = $this->extractParameters(
                $matches
            );

            return $this->runRoute(
                $route,
                $request,
                $parameters
            );
        }

        if ($methodMatched) {
            throw new RuntimeException(
                'Method not allowed.',
                405
            );
        }

        throw new RuntimeException(
            'Route not found.',
            404
        );
    }

    /**
     * Return all registered routes.
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /**
     * Execute the matched route and its middleware.
     */
    private function runRoute(
        array $route,
        Request $request,
        array $parameters
    ): Response {
        $handler = $route['handler'];
        $middleware = $route['middleware'];

        $pipeline = array_reduce(
            array_reverse($middleware),
            function (
                callable $next,
                callable $middleware
            ): callable {
                return function (
                    Request $request,
                    array $parameters
                ) use (
                    $middleware,
                    $next
                ): Response {
                    $result = $middleware(
                        $request,
                        $next,
                        $parameters
                    );

                    return $this->normalizeResponse(
                        $result
                    );
                };
            },
            function (
                Request $request,
                array $parameters
            ) use ($handler): Response {
                $result = $this->invokeHandler(
                    $handler,
                    $request,
                    $parameters
                );

                return $this->normalizeResponse(
                    $result
                );
            }
        );

        return $pipeline(
            $request,
            $parameters
        );
    }

    /**
     * Invoke a route handler.
     *
     * Supported handler styles:
     *
     * function (Request $request)
     * function (Request $request, array $parameters)
     * function (Request $request, string $id)
     * function ()
     */
    private function invokeHandler(
        callable $handler,
        Request $request,
        array $parameters
    ): mixed {
        if ($parameters !== []) {
            return $handler(
                $request,
                ...array_values($parameters)
            );
        }

        return $handler($request);
    }

    /**
     * Convert handler/middleware results to Response.
     */
    private function normalizeResponse(
        mixed $result
    ): Response {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json(
                $result
            );
        }

        if (is_string($result)) {
            return Response::make(
                $result
            );
        }

        if ($result === null) {
            return Response::noContent();
        }

        return Response::make(
            (string) $result
        );
    }

    /**
     * Convert a route path into a regular expression.
     *
     * Example:
     *
     * /resources/{id}
     *
     * becomes:
     *
     * #^/resources/([^/]+)$#
     */
    private function compilePattern(
        string $path
    ): string {
        if ($path === '/') {
            return '#^/$#';
        }

        $segments = explode(
            '/',
            trim($path, '/')
        );

        $pattern = '';

        foreach ($segments as $segment) {
            if (
                strlen($segment) >= 2
                && $segment[0] === '{'
                && $segment[strlen($segment) - 1] === '}'
            ) {
                $parameterName = substr(
                    $segment,
                    1,
                    -1
                );

                if (
                    $parameterName === ''
                    || !preg_match(
                        '/^[A-Za-z_][A-Za-z0-9_]*$/',
                        $parameterName
                    )
                ) {
                    throw new RuntimeException(
                        sprintf(
                            'Invalid route parameter: %s',
                            $segment
                        )
                    );
                }

                $pattern .= '/([^/]+)';
                continue;
            }

            $pattern .= '/' . preg_quote(
                $segment,
                '#'
            );
        }

        return '#^' . $pattern . '/?$#';
    }

    /**
     * Extract named route parameters from the route definition.
     */
    private function extractParameters(
        array $matches
    ): array {
        $parameters = [];

        if (!isset($matches[0])) {
            return $parameters;
        }

        array_shift($matches);

        return array_values($matches);
    }

    /**
     * Normalize route paths.
     */
    private function normalizePath(
        string $path
    ): string {
        $path = trim($path);

        if ($path === '') {
            return '/';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        if ($path !== '/') {
            $path = rtrim(
                $path,
                '/'
            );
        }

        return $path;
    }
}