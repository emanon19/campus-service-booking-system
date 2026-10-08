<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements Middleware
{
    /**
     * Handle the request and enforce CSRF protection.
     *
     * @param Request $request Current HTTP request.
     * @param callable $next Next middleware or route handler.
     * @return mixed Result returned by the next middleware or route handler.
     */
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        if ($this->isSafeMethod($request->method())) {
            Csrf::token();

            return $next($request);
        }

        $token = Csrf::tokenFromRequest($request);

        if (!Csrf::validate($token)) {
            return Response::error(
                'CSRF_TOKEN_INVALID',
                'Invalid CSRF token.'
            );
        }

        return $next($request);
    }

    /**
     * Determine whether the HTTP method does not require CSRF validation.
     *
     * @param string $method HTTP method.
     * @return bool True for safe HTTP methods.
     */
    private function isSafeMethod(
        string $method
    ): bool {
        return in_array(
            strtoupper($method),
            [
                'GET',
                'HEAD',
                'OPTIONS',
            ],
            true
        );
    }
}