<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class LocationPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the authenticated user may perform the action.
     *
     * @param AuthorizationContext $context Authorization context.
     */
    public function can(AuthorizationContext $context): bool
    {
        $userId = $context->userId();

        if ($userId <= 0) {
            return false;
        }

        if ($context->action() === 'list') {
            return $this->authorizationService->hasRole(
                $userId,
                RoleNames::USER
            ) || $this->authorizationService->hasRole(
                $userId,
                RoleNames::SUPERVISOR
            ) || $this->authorizationService->hasRole(
                $userId,
                RoleNames::ADMIN
            );
        }

        if (!$this->authorizationService->hasRole(
            $userId,
            RoleNames::ADMIN
        )) {
            return false;
        }

        $permission = match ($context->action()) {
            'view' => PermissionNames::LOCATIONS_VIEW,
            'create' => PermissionNames::LOCATIONS_CREATE,
            'update', 'activate', 'deactivate' =>
                PermissionNames::LOCATIONS_UPDATE,
            'delete' => PermissionNames::LOCATIONS_DELETE,
            default => null,
        };

        return $permission !== null
            && $this->authorizationService->hasPermission(
                $userId,
                $permission
            );
    }
}