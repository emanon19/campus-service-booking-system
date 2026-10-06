<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Services\AuthorizationService;
use InvalidArgumentException;

final class RoleMiddleware implements Middleware
{
    /**
     * @param AuthorizationService $authorizationService Authorization service.
     * @param array<int, string> $requiredRoles Roles accepted by this middleware.
     */
    public function __construct(
        private AuthorizationService $authorizationService,
        private array $requiredRoles
    ) {
        if ($this->requiredRoles === []) {
            throw new InvalidArgumentException(
                'At least one required role must be provided.'
            );
        }

        foreach ($this->requiredRoles as $role) {
            if (!is_string($role) || $role === '') {
                throw new InvalidArgumentException(
                    'Required roles must be non-empty strings.'
                );
            }
        }
    }

    /**
     * Verify that the authenticated user has at least one required role.
     *
     * @param Request $request Current HTTP request.
     * @param callable $next Next middleware or route handler.
     * @return mixed Result returned by the next middleware or route handler.
     * @throws AuthenticationException When no authenticated user exists.
     * @throws AuthorizationException When the user lacks the required role.
     */
    public function handle(
        Request $request,
        callable $next
    ): mixed {
        $userId = Session::get('auth.user_id');

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new AuthenticationException(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        $userId = (int) $userId;

        if ($userId <= 0) {
            throw new AuthenticationException(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        if (
            !$this->authorizationService->hasAnyRole(
                $userId,
                $this->requiredRoles
            )
        ) {
            throw new AuthorizationException(
                'You do not have the required role.',
                AuthorizationException::ERROR_INSUFFICIENT_ROLE,
                [
                    'required_roles' => $this->requiredRoles,
                ],
                [
                    'user_id' => $userId,
                ]
            );
        }

        return $next($request);
    }
}