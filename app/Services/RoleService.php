<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Models\Role;
use App\Repositories\RoleRepository;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use InvalidArgumentException;

final class RoleService
{
    public function __construct(
        private readonly RoleRepository $roleRepository,
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * List roles when the actor has administrative role-view access.
     *
     * @param int $actorId Authenticated actor ID.
     */
    public function listRoles(int $actorId): Result
    {
        $this->requireValidUserId($actorId);

        if (!$this->canViewRoles($actorId)) {
            return Result::failure(
                'You are not authorized to view all roles.',
                'FORBIDDEN'
            );
        }

        return Result::success(
            array_map(
                fn (Role $role): array => $this->roleData($role),
                $this->roleRepository->findAll()
            ),
            'Roles retrieved successfully.'
        );
    }

    /**
     * Retrieve a role by ID when the actor has role-view access.
     *
     * @param int $actorId Authenticated actor ID.
     * @param int $roleId Target role ID.
     */
    public function getRole(int $actorId, int $roleId): Result
    {
        $this->requireValidUserId($actorId);
        $this->requireValidRoleId($roleId);

        if (!$this->canViewRoles($actorId)) {
            return Result::failure(
                'You are not authorized to view role details.',
                'FORBIDDEN'
            );
        }

        $role = $this->roleRepository->findById($roleId);

        if ($role === null) {
            return Result::failure(
                'Role not found.',
                'ROLE_NOT_FOUND'
            );
        }

        return Result::success(
            $this->roleData($role),
            'Role retrieved successfully.'
        );
    }

    /**
     * Retrieve roles assigned to the authenticated user.
     *
     * The caller must supply the user ID derived from the authenticated
     * session, not from request parameters.
     *
     * @param int $userId Authenticated user ID.
     */
    public function getMyRoles(int $userId): Result
    {
        $this->requireValidUserId($userId);

        return Result::success(
            array_map(
                fn (Role $role): array => $this->roleData($role),
                $this->roleRepository->findByUserId($userId)
            ),
            'User roles retrieved successfully.'
        );
    }

    private function canViewRoles(int $actorId): bool
    {
        return $this->authorizationService->hasRole(
            $actorId,
            RoleNames::ADMIN
        ) || $this->authorizationService->hasPermission(
            $actorId,
            PermissionNames::ROLES_VIEW
        );
    }

    private function requireValidUserId(int $userId): void
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be a positive integer.'
            );
        }
    }

    private function requireValidRoleId(int $roleId): void
    {
        if ($roleId <= 0) {
            throw new InvalidArgumentException(
                'Role ID must be a positive integer.'
            );
        }
    }

    /**
     * Convert a role entity to safe API data.
     *
     * @param Role $role Role entity.
     * @return array{id: int, name: string, description: string|null, created_at: string}
     */
    private function roleData(Role $role): array
    {
        return [
            'id' => $role->getId(),
            'name' => $role->getName(),
            'description' => $role->getDescription(),
            'created_at' => $role->getCreatedAt(),
        ];
    }
}