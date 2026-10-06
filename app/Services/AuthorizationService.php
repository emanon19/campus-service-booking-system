<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use InvalidArgumentException;

final class AuthorizationService
{
    public function __construct(
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository
    ) {
    }

    /**
     * Check whether a user has a specific role.
     *
     * @param int $userId
     * @param string $roleName
     * @return bool
     */
    public function hasRole(
        int $userId,
        string $roleName
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        if ($roleName === '') {
            throw new InvalidArgumentException(
                'Role name cannot be empty.'
            );
        }

        foreach ($this->roleRepository->findByUserId($userId) as $role) {
            if ($role->getName() === $roleName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user has at least one of the specified roles.
     *
     * @param int $userId
     * @param array<int, string> $roleNames
     * @return bool
     */
    public function hasAnyRole(
        int $userId,
        array $roleNames
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            if (!is_string($roleName) || $roleName === '') {
                throw new InvalidArgumentException(
                    'Role names must be non-empty strings.'
                );
            }
        }

        foreach ($this->roleRepository->findByUserId($userId) as $role) {
            if (in_array($role->getName(), $roleNames, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user has a specific permission.
     *
     * @param int $userId
     * @param string $permissionName
     * @return bool
     */
    public function hasPermission(
        int $userId,
        string $permissionName
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        if ($permissionName === '') {
            throw new InvalidArgumentException(
                'Permission name cannot be empty.'
            );
        }

        return $this->permissionRepository->userHasPermission(
            $userId,
            $permissionName
        );
    }

    /**
     * Check whether a user has at least one of the specified permissions.
     *
     * @param int $userId
     * @param array<int, string> $permissionNames
     * @return bool
     */
    public function hasAnyPermission(
        int $userId,
        array $permissionNames
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        if ($permissionNames === []) {
            return false;
        }

        foreach ($permissionNames as $permissionName) {
            if (!is_string($permissionName) || $permissionName === '') {
                throw new InvalidArgumentException(
                    'Permission names must be non-empty strings.'
                );
            }
        }

        foreach ($permissionNames as $permissionName) {
            if (
                $this->permissionRepository->userHasPermission(
                    $userId,
                    $permissionName
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user is authorized by role or permission.
     *
     * @param int $userId
     * @param string|null $roleName
     * @param string|null $permissionName
     * @return bool
     */
    public function can(
        int $userId,
        ?string $roleName = null,
        ?string $permissionName = null
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        if ($roleName === null && $permissionName === null) {
            return false;
        }

        if ($roleName !== null && $roleName === '') {
            throw new InvalidArgumentException(
                'Role name cannot be empty.'
            );
        }

        if ($permissionName !== null && $permissionName === '') {
            throw new InvalidArgumentException(
                'Permission name cannot be empty.'
            );
        }

        if (
            $roleName !== null
            && $this->hasRole($userId, $roleName)
        ) {
            return true;
        }

        if (
            $permissionName !== null
            && $this->hasPermission($userId, $permissionName)
        ) {
            return true;
        }

        return false;
    }
}