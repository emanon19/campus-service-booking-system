<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use InvalidArgumentException;

$service = new AuthorizationService(
    new RoleRepository(),
    new PermissionRepository()
);

$tests = [
    'hasRole returns true for assigned role' => function () use ($service): void {
        assert(
            $service->hasRole(1, 'admin') === true
        );
    },

    'hasRole returns false for unassigned role' => function () use ($service): void {
        assert(
            $service->hasRole(4, 'admin') === false
        );
    },

    'hasRole returns false for missing user' => function () use ($service): void {
        assert(
            $service->hasRole(999999, 'admin') === false
        );
    },

    'hasAnyRole returns true when one role matches' => function () use ($service): void {
        assert(
            $service->hasAnyRole(
                1,
                ['user', 'admin']
            ) === true
        );
    },

    'hasAnyRole returns false when no role matches' => function () use ($service): void {
        assert(
            $service->hasAnyRole(
                4,
                ['admin', 'supervisor']
            ) === false
        );
    },

    'hasPermission returns true for assigned permission' => function () use ($service): void {
        assert(
            $service->hasPermission(
                1,
                'system_settings.update'
            ) === true
        );
    },

    'hasPermission returns false for unassigned permission' => function () use ($service): void {
        assert(
            $service->hasPermission(
                4,
                'system_settings.update'
            ) === false
        );
    },

    'hasAnyPermission returns true when one permission matches' => function () use ($service): void {
        assert(
            $service->hasAnyPermission(
                4,
                [
                    'system_settings.update',
                    'resources.view',
                ]
            ) === true
        );
    },

    'hasAnyPermission returns false when no permission matches' => function () use ($service): void {
        assert(
            $service->hasAnyPermission(
                4,
                [
                    'system_settings.update',
                    'audit_logs.view',
                ]
            ) === false
        );
    },

    'can returns true when role matches' => function () use ($service): void {
        assert(
            $service->can(
                1,
                roleName: 'admin'
            ) === true
        );
    },

    'can returns true when permission matches' => function () use ($service): void {
        assert(
            $service->can(
                4,
                permissionName: 'resources.view'
            ) === true
        );
    },

    'can returns false when neither role nor permission matches' => function () use ($service): void {
        assert(
            $service->can(
                4,
                roleName: 'admin',
                permissionName: 'system_settings.update'
            ) === false
        );
    },

    'hasAnyRole returns false for empty roles' => function () use ($service): void {
        assert(
            $service->hasAnyRole(1, []) === false
        );
    },

    'hasAnyPermission returns false for empty permissions' => function () use ($service): void {
        assert(
            $service->hasAnyPermission(1, []) === false
        );
    },

    'can returns false without authorization criteria' => function () use ($service): void {
        assert(
            $service->can(1) === false
        );
    },

    'hasRole rejects empty role name' => function () use ($service): void {
        try {
            $service->hasRole(1, '');
            assert(false);
        } catch (InvalidArgumentException) {
            assert(true);
        }
    },

    'hasPermission rejects empty permission name' => function () use ($service): void {
        try {
            $service->hasPermission(1, '');
            assert(false);
        } catch (InvalidArgumentException) {
            assert(true);
        }
    },

    'hasAnyRole rejects invalid role names' => function () use ($service): void {
        try {
            $service->hasAnyRole(1, ['admin', '']);
            assert(false);
        } catch (InvalidArgumentException) {
            assert(true);
        }
    },

    'hasAnyPermission rejects invalid permission names' => function () use ($service): void {
        try {
            $service->hasAnyPermission(1, ['resources.view', '']);
            assert(false);
        } catch (InvalidArgumentException) {
            assert(true);
        }
    },

    'invalid user id is denied' => function () use ($service): void {
        assert(
            $service->hasRole(0, 'admin') === false
        );

        assert(
            $service->hasPermission(
                -1,
                'resources.view'
            ) === false
        );
    },
];

foreach ($tests as $name => $test) {
    try {
        $test();
        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        echo "FAIL: {$name}" . PHP_EOL;
        echo $exception->getMessage() . PHP_EOL;
        exit(1);
    }
}

echo 'AuthorizationService tests passed.' . PHP_EOL;