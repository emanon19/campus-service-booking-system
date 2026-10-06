<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Permission;
use App\Repositories\PermissionRepository;

$repository = new PermissionRepository();

$tests = [
    'findById returns a Permission entity' => function () use ($repository): void {
        $permission = $repository->findById(1);

        assert($permission instanceof Permission);
        assert($permission->getId() === 1);
        assert($permission->getName() !== '');
    },

    'findByName returns the correct permission' => function () use ($repository): void {
        $permission = $repository->findByName('resources.view');

        assert($permission instanceof Permission);
        assert($permission->getName() === 'resources.view');
    },

    'findById returns null for missing permission' => function () use ($repository): void {
        $permission = $repository->findById(32767);

        assert($permission === null);
    },

    'findByName returns null for missing permission' => function () use ($repository): void {
        $permission = $repository->findByName('missing.permission');

        assert($permission === null);
    },

    'findByRoleId returns assigned permissions' => function () use ($repository): void {
        $permissions = $repository->findByRoleId(1);

        assert(is_array($permissions));
        assert(count($permissions) >= 1);

        foreach ($permissions as $permission) {
            assert($permission instanceof Permission);
        }
    },

    'findByRoleId returns empty array for missing role' => function () use ($repository): void {
        $permissions = $repository->findByRoleId(32767);

        assert(is_array($permissions));
        assert($permissions === []);
    },

    'findByUserId returns permissions through roles' => function () use ($repository): void {
        $permissions = $repository->findByUserId(1);

        assert(is_array($permissions));
        assert(count($permissions) >= 1);

        foreach ($permissions as $permission) {
            assert($permission instanceof Permission);
        }
    },

    'findByUserId returns empty array for missing user' => function () use ($repository): void {
        $permissions = $repository->findByUserId(999999);

        assert(is_array($permissions));
        assert($permissions === []);
    },

    'userHasPermission returns true for assigned permission' => function () use ($repository): void {
        assert(
            $repository->userHasPermission(
                1,
                'resources.view'
            ) === true
        );
    },

    'userHasPermission returns false for unassigned permission' => function () use ($repository): void {
        assert(
            $repository->userHasPermission(
                1,
                'system_settings.update'
            ) === false
        );
    },

    'userHasPermission returns false for missing user' => function () use ($repository): void {
        assert(
            $repository->userHasPermission(
                999999,
                'resources.view'
            ) === false
        );
    },

    'userHasPermission returns false for missing permission' => function () use ($repository): void {
        assert(
            $repository->userHasPermission(
                1,
                'missing.permission'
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

echo 'PermissionRepository tests passed.' . PHP_EOL;