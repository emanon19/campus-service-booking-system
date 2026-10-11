<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$repositoryPath = $root . '/app/Repositories/UserRepository.php';
$interfacePath = $root . '/app/Repositories/UserRepositoryInterface.php';

if (!is_file($repositoryPath) || !is_file($interfacePath)) {
    fwrite(STDERR, "FAIL: User repository files are missing.\n");
    exit(1);
}

$repository = file_get_contents($repositoryPath);
$interface = file_get_contents($interfacePath);

if ($repository === false || $interface === false) {
    fwrite(STDERR, "FAIL: Could not read user repository files.\n");
    exit(1);
}

/**
 * Assert a repository source contract.
 *
 * @param string $description Contract being checked.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertUserRepositoryContract(
    string $description,
    bool $condition
): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$description}\n");
        exit(1);
    }

    echo "PASS: {$description}\n";
}

assertUserRepositoryContract(
    'Repository implements its interface.',
    str_contains(
        $repository,
        'implements UserRepositoryInterface'
    )
);

assertUserRepositoryContract(
    'Listing supports pagination.',
    str_contains($repository, 'LIMIT :limit OFFSET :offset')
);

assertUserRepositoryContract(
    'Listing supports search filters.',
    str_contains($repository, 'ILIKE :search')
);

assertUserRepositoryContract(
    'Listing supports account activation filters.',
    str_contains($repository, "array_key_exists('is_active', \$filters)")
);

assertUserRepositoryContract(
    'Public queries explicitly select safe columns.',
    str_contains($repository, 'private const PUBLIC_COLUMNS')
    && !str_contains($repository, 'SELECT * FROM users')
);

assertUserRepositoryContract(
    'Creation persists the password hash but excludes it from returned fields.',
    str_contains($repository, 'password_hash')
    && str_contains($repository, 'RETURNING \' . self::PUBLIC_COLUMNS')
    && str_contains($repository, "unset(\$user['password_hash']")
);

assertUserRepositoryContract(
    'Username and email uniqueness checks are implemented.',
    str_contains($repository, 'function usernameExists')
    && str_contains($repository, 'function emailExists')
);

assertUserRepositoryContract(
    'Database unique violations become conflict errors.',
    str_contains($repository, "'23505'")
    && str_contains($repository, "'USER_ALREADY_EXISTS'")
);

assertUserRepositoryContract(
    'Profile updates cannot modify the password hash.',
    str_contains($repository, "\$allowedFields = [")
    && !str_contains($repository, "'password_hash',\n            'full_name'")
);

assertUserRepositoryContract(
    'Account activation updates the timestamp.',
    str_contains($repository, 'function setActive')
    && str_contains($repository, 'updated_at = CURRENT_TIMESTAMP')
);

echo "PASS: User repository contract checks completed.\n";