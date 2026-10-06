<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class SupervisorPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the authenticated supervisor may perform the action.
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

        if (!$this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::SUPERVISOR
        )) {
            return false;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'approve' => $this->canApprove($context),
            'reject' => $this->canReject($context),
            default => false,
        };
    }

    /**
     * Determine whether the supervisor may view the target.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        return $this->hasSupervisorPermission(
            $context,
            PermissionNames::APPROVALS_VIEW
        );
    }

    /**
     * Determine whether the supervisor may approve the target.
     */
    private function canApprove(
        AuthorizationContext $context
    ): bool {
        return $this->hasSupervisorScope(
            $context
        ) && $this->hasSupervisorPermission(
            $context,
            PermissionNames::APPROVALS_APPROVE
        );
    }

    /**
     * Determine whether the supervisor may reject the target.
     */
    private function canReject(
        AuthorizationContext $context
    ): bool {
        return $this->hasSupervisorScope(
            $context
        ) && $this->hasSupervisorPermission(
            $context,
            PermissionNames::APPROVALS_REJECT
        );
    }

    /**
     * Determine whether the supervisor has the required permission.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param string $permissionName Required permission.
     * @return bool True when the permission is assigned.
     */
    private function hasSupervisorPermission(
        AuthorizationContext $context,
        string $permissionName
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            $permissionName
        );
    }

    /**
     * Determine whether the target falls within the supervisor's scope.
     *
     * A target without an assigned supervisor is not considered
     * within an individual supervisor's scope.
     */
    private function hasSupervisorScope(
        AuthorizationContext $context
    ): bool {
        $supervisorId = $context->attribute(
            'supervisor_id'
        );

        if (
            !is_int($supervisorId)
            && !(
                is_string($supervisorId)
                && ctype_digit($supervisorId)
            )
        ) {
            return false;
        }

        return (int) $supervisorId === $context->userId();
    }
}