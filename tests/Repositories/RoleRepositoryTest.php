<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Role;
use App\Repositories\RoleRepository;

$repository = new RoleRepository();

$tests = [
    'findById returns a Role entity' => function () use ($repository): void {
        $role = $repository->findById(1);

        assert($role instanceof Role);
        assert($role->getId() === 1);
        assert($role->getName() === Role::USER);
    },

    'findByName returns the correct role' => function () use ($repository): void {
        $role = $repository->findByName(Role::SUPERVISOR);

        assert($role instanceof Role);
        assert($role->getName() === Role::SUPERVISOR);
        assert($role->isSupervisor() === true);
    },

    'findById returns null for missing role' => function () use ($repository): void {
        $role = $repository->findById(32767);

        assert($role === null);
    },

    'findByName returns null for missing role' => function () use ($repository): void {
        $role = $repository->findByName('missing-role');

        assert($role === null);
    },

    'findByUserId returns assigned roles' => function () use ($repository): void {
        $roles = $repository->findByUserId(1);

        assert(is_array($roles));
        assert(count($roles) >= 1);

        foreach ($roles as $role) {
            assert($role instanceof Role);
        }
    },

    'findByUserId returns empty array for user without roles' => function () use ($repository): void {
        $roles = $repository->findByUserId(999999);

        assert(is_array($roles));
        assert($roles === []);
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

echo 'RoleRepository tests passed.' . PHP_EOL;