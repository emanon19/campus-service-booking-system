<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\Middleware;
use RuntimeException;

final class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     path: string,
     *     pattern: string,
     *     handler: callable,
     *     middleware: array<int, callable|Middleware>
     * }>
     */
    private array $routes = [];

    /**
     * Register a GET route.
     *
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param array<int, string> $methods HTTP methods.
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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
     *
     * @param string $method HTTP method.
     * @param string $path Route path.
     * @param callable $handler Route handler.
     * @param array<int, callable|Middleware> $middleware Route middleware.
     * @return self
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

        foreach ($middleware as $item) {
            if (
                !is_callable($item)
                && !$item instanceof Middleware
            ) {
                throw new RuntimeException(
                    'Route middleware must be callable or implement Middleware.'
                );
            }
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
     *
     * @param Request $request Current HTTP request.
     * @return Response Route response.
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
     *
     * @return array<int, array<string, mixed>> Registered routes.
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /**
     * Execute the matched route and its middleware.
     *
     * @param array<string, mixed> $route Matched route definition.
     * @param Request $request Current HTTP request.
     * @param array<int, string> $parameters Route parameters.
     * @return Response Route response.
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
                callable|Middleware $middleware
            ): callable {
                return function (
                    Request $request
                ) use (
                    $middleware,
                    $next
                ): Response {
                    $result = $this->invokeMiddleware(
                        $middleware,
                        $request,
                        $next
                    );

                    return $this->normalizeResponse(
                        $result
                    );
                };
            },
            function (
                Request $request
            ) use (
                $handler,
                $parameters
            ): Response {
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

        return $pipeline($request);
    }

    /**
     * Invoke route middleware.
     *
     * Middleware objects receive the standard two-argument
     * middleware contract. Callable middleware receives the
     * request and next handler.
     *
     * @param callable|Middleware $middleware Middleware instance/callable.
     * @param Request $request Current HTTP request.
     * @param callable $next Next pipeline handler.
     * @return mixed Middleware result.
     */
    private function invokeMiddleware(
        callable|Middleware $middleware,
        Request $request,
        callable $next
    ): mixed {
        if ($middleware instanceof Middleware) {
            return $middleware->handle(
                $request,
                $next
            );
        }

        return $middleware(
            $request,
            $next
        );
    }

    /**
     * Invoke a route handler.
     *
     * @param callable $handler Route handler.
     * @param Request $request Current HTTP request.
     * @param array<int, string> $parameters Route parameters.
     * @return mixed Handler result.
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
     *
     * @param mixed $result Result returned by a handler or middleware.
     * @return Response Normalized response.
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
     * @param string $path Normalized route path.
     * @return string Compiled route pattern.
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
     * Extract route parameters from a regular-expression match.
     *
     * @param array<int, string> $matches Regex matches.
     * @return array<int, string> Route parameter values.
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
     *
     * @param string $path Route path.
     * @return string Normalized route path.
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