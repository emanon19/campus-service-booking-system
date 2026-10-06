<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class AdminPolicy extends AbstractPolicy
{
    private const PROTECTED_ACTIONS = [
        'assign_role',
        'remove_role',
        'update_system_settings',
    ];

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
        if (!$this->isAdmin($context)) {
            return false;
        }

        return match ($context->action()) {
            'view' => true,
            'assign_role' => $this->canAssignRole($context),
            'remove_role' => $this->canRemoveRole($context),
            'update_system_settings' => $this->canUpdateSystemSettings(
                $context
            ),
            default => false,
        };
    }

    /**
     * Determine whether the authenticated user is an administrator.
     */
    private function isAdmin(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        );
    }

    /**
     * Determine whether the administrator may assign a role.
     *
     * An administrator cannot assign an administrative role to
     * another user through the generic role-assignment operation.
     * Administrative role escalation is handled separately.
     */
    private function canAssignRole(
        AuthorizationContext $context
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::ROLES_ASSIGN
        )) {
            return false;
        }

        $roleName = $context->attribute('role_name');

        if (
            !is_string($roleName)
            || $roleName === ''
        ) {
            return false;
        }

        if ($roleName === RoleNames::ADMIN) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the administrator may remove a role.
     *
     * Administrative roles are protected from generic role removal.
     */
    private function canRemoveRole(
        AuthorizationContext $context
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::ROLES_ASSIGN
        )) {
            return false;
        }

        $roleName = $context->attribute('role_name');

        if (
            !is_string($roleName)
            || $roleName === ''
        ) {
            return false;
        }

        return $roleName !== RoleNames::ADMIN;
    }

    /**
     * Determine whether the administrator may update system settings.
     */
    private function canUpdateSystemSettings(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::SYSTEM_SETTINGS_UPDATE
        );
    }
}