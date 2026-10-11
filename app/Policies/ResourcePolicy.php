<?php

declare(strict_types=1);

namespace App\Policies;

use App\Repositories\ResourceRepositoryInterface;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class ResourcePolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService,
        private readonly ResourceRepositoryInterface $resourceRepository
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

        $isAdmin = $this->authorizationService->hasRole(
            $userId,
            RoleNames::ADMIN
        );

        return match ($context->action()) {
            'view' => $this->authorizationService->hasPermission(
                $userId,
                PermissionNames::RESOURCES_VIEW
            ),
            'create' => $this->authorizationService->hasPermission(
                $userId,
                PermissionNames::RESOURCES_CREATE
            ),
            'update' => $this->canManage(
                $context,
                PermissionNames::RESOURCES_UPDATE,
                $isAdmin
            ),
            'delete' => $this->canManage(
                $context,
                PermissionNames::RESOURCES_DELETE,
                $isAdmin
            ),
            default => false,
        };
    }

    /**
     * Check the action permission and, for non-admins, database-backed scope.
     */
    private function canManage(
        AuthorizationContext $context,
        string $permission,
        bool $isAdmin
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            $permission
        )) {
            return false;
        }

        if ($isAdmin) {
            return true;
        }

        $resourceId = $context->resourceId();

        if (
            (!is_int($resourceId) && !(
                is_string($resourceId)
                && ctype_digit($resourceId)
            ))
            || (int) $resourceId <= 0
        ) {
            return false;
        }

        return $this->resourceRepository->isSupervisorAssigned(
            (int) $resourceId,
            $context->userId()
        );
    }
}