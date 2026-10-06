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
     * @return bool True when the action is authorized.
     */
    public function can(
        AuthorizationContext $context
    ): bool {
        if ($this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        )) {
            return true;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'update' => $this->canUpdate($context),
            'create' => $this->canCreate($context),
            'delete' => $this->canDelete($context),
            default => false,
        };
    }

    /**
     * Determine whether a user may view the target user.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        if ($this->isSelf($context)) {
            return true;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_VIEW
        );
    }

    /**
     * Determine whether a user may update the target user.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        if ($this->isSelf($context)) {
            return true;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_UPDATE
        );
    }

    /**
     * Determine whether a user may create another user.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_CREATE
        );
    }

    /**
     * Determine whether a user may delete another user.
     */
    private function canDelete(
        AuthorizationContext $context
    ): bool {
        if ($this->isSelf($context)) {
            return false;
        }

        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::USERS_DELETE
        );
    }

    /**
     * Determine whether the authorization context targets the
     * authenticated user's own account.
     */
    private function isSelf(
        AuthorizationContext $context
    ): bool {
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