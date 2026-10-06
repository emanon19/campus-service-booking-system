<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ResourceType;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class ResourceTypePolicy extends AbstractPolicy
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
            return $this->canAdminAction($context);
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            default => false,
        };
    }

    /**
     * Determine whether an administrator may perform the action.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the action is authorized.
     */
    private function canAdminAction(
        AuthorizationContext $context
    ): bool {
        return match ($context->action()) {
            'view' => $this->hasPermission(
                $context,
                PermissionNames::RESOURCE_TYPES_VIEW
            ),
            'create' => $this->hasPermission(
                $context,
                PermissionNames::RESOURCE_TYPES_CREATE
            ),
            'update' => $this->hasPermission(
                $context,
                PermissionNames::RESOURCE_TYPES_UPDATE
            ),
            'activate',
            'deactivate' => $this->hasPermission(
                $context,
                PermissionNames::RESOURCE_TYPES_UPDATE
            ),
            default => false,
        };
    }

    /**
     * Determine whether a non-administrator may view the resource type.
     *
     * Only active resource types are visible to regular users and
     * supervisors.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the resource type may be viewed.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        if (!$this->hasPermission(
            $context,
            PermissionNames::RESOURCE_TYPES_VIEW
        )) {
            return false;
        }

        return $this->isActive($context);
    }

    /**
     * Determine whether the user has the required permission.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param string $permission Permission name.
     * @return bool True when the permission is assigned.
     */
    private function hasPermission(
        AuthorizationContext $context,
        string $permission
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            $permission
        );
    }

    /**
     * Determine whether the target resource type is active.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the resource type is active.
     */
    private function isActive(
        AuthorizationContext $context
    ): bool {
        $resource = $context->resource();

        if ($resource instanceof ResourceType) {
            return $resource->isActive();
        }

        $isActive = $context->attribute('is_active');

        if (!is_bool($isActive)) {
            return false;
        }

        return $isActive;
    }
}