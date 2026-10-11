<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class UserPolicy extends AbstractPolicy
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
        if ($this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        )) {
            return true;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'update' => $this->canUpdate($context),
            'manage_status' => $this->canManageStatus($context),
            'create' => $this->canCreate($context),
            'delete' => $this->canDelete($context),
            default => false,
        };
    }

    private function canView(AuthorizationContext $context): bool
    {
        if ($this->isSelf($context)) {
            return true;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_VIEW
        );
    }

    private function canUpdate(AuthorizationContext $context): bool
    {
        if ($this->isSelf($context)) {
            return true;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_UPDATE
        );
    }

    /**
     * Only users with user-management permission may change account status.
     * Self-service profile permissions do not grant this capability.
     */
    private function canManageStatus(
        AuthorizationContext $context
    ): bool {
        if ($this->isSelf($context)) {
            return false;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_UPDATE
        );
    }

    private function canCreate(AuthorizationContext $context): bool
    {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_CREATE
        );
    }

    private function canDelete(AuthorizationContext $context): bool
    {
        if ($this->isSelf($context)) {
            return false;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_DELETE
        );
    }

    private function isSelf(AuthorizationContext $context): bool
    {
        $targetUserId = $context->resourceId();

        if (
            !is_int($targetUserId)
            && !(
                is_string($targetUserId)
                && ctype_digit($targetUserId)
            )
        ) {
            return false;
        }

        return (int) $targetUserId === $context->userId();
    }
}