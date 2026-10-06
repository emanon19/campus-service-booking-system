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
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_UPDATE
        );
    }

    /**
     * Determine whether the user may delete a resource.
     */
    private function canDelete(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::RESOURCES_DELETE
        );
    }
}