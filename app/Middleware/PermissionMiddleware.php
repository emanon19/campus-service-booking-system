<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Services\AuthorizationService;
use InvalidArgumentException;

final class PermissionMiddleware implements Middleware
{
    /**
     * @param AuthorizationService $authorizationService Authorization service.
     * @param array<int, string> $requiredPermissions Permissions accepted by this middleware.
     */
    public function __construct(
        private AuthorizationService $authorizationService,
        private array $requiredPermissions
    ) {
        if ($this->requiredPermissions === []) {
            throw new InvalidArgumentException(
                'At least one required permission must be provided.'
            );
        }

        foreach ($this->requiredPermissions as $permission) {
            if (
                !is_string($permission)
                || $permission === ''
            ) {
                throw new InvalidArgumentException(
                    'Required permissions must be non-empty strings.'
                );
            }
        }
    }

    /**
     * Verify that the authenticated user has at least one required permission.
     *
     * @param Request $request Current HTTP request.
     * @param callable $next Next middleware or route handler.
     * @return mixed Result returned by the next middleware or route handler.
     * @throws AuthenticationException When no authenticated user exists.
     * @throws AuthorizationException When the user lacks the required permission.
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
            !$this->authorizationService->hasAnyPermission(
                $userId,
                $this->requiredPermissions
            )
        ) {
            throw new AuthorizationException(
                'You do not have the required permission.',
                AuthorizationException::ERROR_FORBIDDEN,
                [
                    'required_permissions' => $this->requiredPermissions,
                ],
                [
                    'user_id' => $userId,
                ]
            );
        }

        return $next($request);
    }
}