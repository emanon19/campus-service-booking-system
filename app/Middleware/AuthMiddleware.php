<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;

final class AuthMiddleware implements Middleware
{
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $userId = Session::get('auth_user_id');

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