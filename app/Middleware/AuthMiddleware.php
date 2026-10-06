<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Services\AuthService;

final class AuthMiddleware implements Middleware
{
    public function __construct(
        private AuthService $authService
    ) {
    }

    /**
     * Verify that the request has an authenticated active user.
     *
     * @param Request $request Current HTTP request.
     * @param callable $next Next middleware or route handler.
     * @return mixed Result returned by the next middleware or route handler.
     * @throws AuthenticationException When no valid authenticated user exists.
     */
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $user = $this->authService->getAuthenticatedUser();

        if ($user === null) {
            throw new AuthenticationException(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        if (!$user->isActive()) {
            Session::forget('auth.user_id');

            throw new AuthenticationException(
                'Authentication failed.',
                'ACCOUNT_INACTIVE'
            );
        }

        return $next($request);
    }
}