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
     * Determine whether the user may view locations.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the permission is assigned.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::LOCATIONS_VIEW
        );
    }

    /**
     * Determine whether the user may create locations.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the permission is assigned.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::LOCATIONS_CREATE
        );
    }

    /**
     * Determine whether the user may update locations.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the permission is assigned.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::LOCATIONS_UPDATE
        );
    }

    /**
     * Determine whether the user may delete locations.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the permission is assigned.
     */
    private function canDelete(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::LOCATIONS_DELETE
        );
    }
}