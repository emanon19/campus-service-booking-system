<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class ResourcePolicy extends AbstractPolicy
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
            'create' => $this->canCreate($context),
            'update' => $this->canUpdate($context),
            'delete' => $this->canDelete($context),
            default => false,
        };
    }

    /**
     * Determine whether the user may view resources.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_VIEW
        );
    }

    /**
     * Determine whether the user may create resources.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_CREATE
        );
    }

    /**
     * Determine whether the user may update a resource.
     *
     * A non-admin must have both the resource permission and the
     * resource-management scope supplied by the caller.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_UPDATE
        )) {
            return false;
        }

        return $this->hasResourceScope($context);
    }

    /**
     * Determine whether the user may delete a resource.
     *
     * A non-admin must have both the resource permission and the
     * resource-management scope supplied by the caller.
     */
    private function canDelete(
        AuthorizationContext $context
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_DELETE
        )) {
            return false;
        }

        return $this->hasResourceScope($context);
    }

    /**
     * Determine whether the resource is within the user's management scope.
     */
    private function hasResourceScope(
        AuthorizationContext $context
    ): bool {
        if (
            $context->attribute('manager_id') !== null
            && ResourceOwnership::isInScope(
                $context,
                'manager_id'
            )
        ) {
            return true;
        }

        if (
            $context->attribute('supervisor_id') !== null
            && ResourceOwnership::isInScope(
                $context,
                'supervisor_id'
            )
        ) {
            return true;
        }

        return false;
    }
}