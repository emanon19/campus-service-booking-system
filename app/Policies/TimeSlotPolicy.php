<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class TimeSlotPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the authenticated user may perform the action.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the action is authorized.
     */
    public function can(AuthorizationContext $context): bool
    {
        $userId = $context->userId();

        if ($userId <= 0) {
            return false;
        }

        if (in_array($context->action(), ['list', 'view'], true)) {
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
            'view' => PermissionNames::TIME_SLOTS_VIEW,
            'create' => PermissionNames::TIME_SLOTS_CREATE,
            'update', 'activate', 'deactivate' =>
                PermissionNames::TIME_SLOTS_UPDATE,
            'delete' => PermissionNames::TIME_SLOTS_DELETE,
            default => null,
        };

        return $permission !== null
            && $this->authorizationService->hasPermission(
                $userId,
                $permission
            );
    }
}