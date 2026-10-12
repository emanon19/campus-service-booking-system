<?php

declare(strict_types=1);

use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;

$projectRoot = dirname(__DIR__, 1);
$autoloadPath = $projectRoot . '/bootstrap.php';

if (is_file($autoloadPath)) {
    require_once $autoloadPath;
} else {
    spl_autoload_register(
        static function (string $class) use ($projectRoot): void {
            $prefix = 'App\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $file = $projectRoot . '/app/'
                . str_replace('\\', '/', substr($class, strlen($prefix)))
                . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        }
    );
}

/**
 * Run an assertion and stop immediately when it fails.
 */
function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }

    echo "PASS: {$message}" . PHP_EOL;
}

try {
    $roleRepository = new RoleRepository();
    $permissionRepository = new PermissionRepository();

    $authorizationService = new AuthorizationService(
        $roleRepository,
        $permissionRepository
    );

    /*
     * These checks validate invalid input without requiring a database query.
     */
    check(
        !$authorizationService->hasRole(0, 'admin'),
        'Non-positive user ID is denied role checks.'
    );

    check(
        !$authorizationService->hasAnyRole(0, ['admin']),
        'Non-positive user ID is denied multi-role checks.'
    );

    check(
        !$authorizationService->hasPermission(0, 'booking.read'),
        'Non-positive user ID is denied permission checks.'
    );

    check(
        !$authorizationService->hasAnyPermission(0, ['booking.read']),
        'Non-positive user ID is denied multi-permission checks.'
    );

    check(
        !$authorizationService->can(0, 'admin', null),
        'Non-positive user ID is denied authorization checks.'
    );

    check(
        !$authorizationService->can(1),
        'Authorization without a role or permission requirement is denied.'
    );

    foreach ([
        static fn () => $authorizationService->hasRole(1, '  '),
        static fn () => $authorizationService->hasPermission(1, '  '),
        static fn () => $authorizationService->hasAnyRole(1, ['admin', '  ']),
        static fn () => $authorizationService->hasAnyPermission(1, ['booking.read', '  ']),
    ] as $index => $operation) {
        try {
            $operation();
            check(false, 'Empty authorization names are rejected (case ' . ($index + 1) . ').');
        } catch (InvalidArgumentException) {
            check(true, 'Empty authorization names are rejected (case ' . ($index + 1) . ').');
        }
    }

    echo PHP_EOL . 'AuthorizationService input-validation tests passed.' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        'ERROR: ' . $exception::class . ': ' . $exception->getMessage() . PHP_EOL
    );
    exit(1);
}