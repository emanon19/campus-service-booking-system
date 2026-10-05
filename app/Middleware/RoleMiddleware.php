<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Repositories\RoleRepository;

final class RoleMiddleware implements Middleware
{
    public function __construct(
        private readonly RoleRepository $roleRepository
    ) {
    }

    /**
     * @param array<int, string> $requiredRoles
     */
    public function handle(
        Request $request,
        callable $next,
        array $requiredRoles = []
    ): mixed {
        if ($requiredRoles === []) {
            return $next($request);
        }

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

        $userId = (int) $userId;

        if (
            !$this->roleRepository->userHasAnyRole(
                $userId,
                $requiredRoles
            )
        ) {
            throw new AuthorizationException(
                'You do not have permission to access this resource.',
                'INSUFFICIENT_ROLE'
            );
        }

        return $next($request);
    }
}