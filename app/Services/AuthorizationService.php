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
     * @param int $userId User identifier.
     * @param string $roleName Role name to check.
     */
    public function hasRole(
        int $userId,
        string $roleName
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        $roleName = $this->normalizeName($roleName, 'Role');

        foreach ($this->roleRepository->findByUserId($userId) as $role) {
            if (
                $this->normalizeName($role->getName(), 'Stored role')
                === $roleName
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user has at least one specified role.
     *
     * @param int $userId User identifier.
     * @param array<int, string> $roleNames Role names to check.
     */
    public function hasAnyRole(
        int $userId,
        array $roleNames
    ): bool {
        if ($userId <= 0 || $roleNames === []) {
            return false;
        }

        $normalizedNames = $this->normalizeNames($roleNames, 'Role');

        foreach ($this->roleRepository->findByUserId($userId) as $role) {
            if (
                in_array(
                    $this->normalizeName($role->getName(), 'Stored role'),
                    $normalizedNames,
                    true
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a user has a specific permission.
     *
     * @param int $userId User identifier.
     * @param string $permissionName Permission name to check.
     */
    public function hasPermission(
        int $userId,
        string $permissionName
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        $permissionName = $this->normalizeName(
            $permissionName,
            'Permission'
        );

        return $this->permissionRepository->userHasPermission(
            $userId,
            $permissionName
        );
    }

    /**
     * Check whether a user has at least one specified permission.
     *
     * @param int $userId User identifier.
     * @param array<int, string> $permissionNames Permission names to check.
     */
    public function hasAnyPermission(
        int $userId,
        array $permissionNames
    ): bool {
        if ($userId <= 0 || $permissionNames === []) {
            return false;
        }

        $normalizedNames = $this->normalizeNames(
            $permissionNames,
            'Permission'
        );

        foreach ($normalizedNames as $permissionName) {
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
     * @param int $userId User identifier.
     * @param string|null $roleName Optional role requirement.
     * @param string|null $permissionName Optional permission requirement.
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

    private function normalizeName(
        string $name,
        string $type
    ): string {
        $normalized = strtolower(trim($name));

        if ($normalized === '') {
            throw new InvalidArgumentException(
                $type . ' name cannot be empty.'
            );
        }

        return $normalized;
    }

    /**
     * @param array<int, string> $names Names to normalize.
     * @return array<int, string>
     */
    private function normalizeNames(
        array $names,
        string $type
    ): array {
        $normalized = [];

        foreach ($names as $name) {
            if (!is_string($name)) {
                throw new InvalidArgumentException(
                    $type . ' names must be non-empty strings.'
                );
            }

            $normalized[] = $this->normalizeName($name, $type);
        }

        return array_values(array_unique($normalized));
    }
}