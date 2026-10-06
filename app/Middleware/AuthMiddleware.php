<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;

final class AuthMiddleware implements Middleware
{
    private const SESSION_USER_ID = 'auth.user_id';

    /**
     * Verify that the request has an authenticated user session.
     *
     * @param Request $request Current HTTP request.
     * @param callable $next Next middleware or route handler.
     * @return mixed Result returned by the next middleware or route handler.
     * @throws AuthenticationException When no authenticated user exists.
     */
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $userId = Session::get(
            self::SESSION_USER_ID
        );

        if (
            !is_int($userId)
            && !ctype_digit((string) $userId)
        ) {
            throw new AuthenticationException(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        return $next($request);
    }
}