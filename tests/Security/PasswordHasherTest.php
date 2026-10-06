<?php

declare(strict_types=1);

use App\Security\PasswordHasher;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$results = [];

function check(bool $condition, string $message): void
{
    global $results;

    if (!$condition) {
        throw new RuntimeException(
            "FAIL: {$message}"
        );
    }

    $results[] = $message;
}

try {
    $hasher = new PasswordHasher();

    $password = 'CorrectPassword123!';
    $hash = $hasher->hash($password);

    check(
        $hash !== $password,
        'Password is not stored as plain text.'
    );

    check(
        password_get_info($hash)['algo'] !== 0,
        'Generated password hash uses a supported password algorithm.'
    );

    check(
        $hasher->verify($password, $hash),
        'Correct password verifies successfully.'
    );

    check(
        !$hasher->verify('WrongPassword123!', $hash),
        'Incorrect password is rejected.'
    );

    check(
        !$hasher->needsRehash($hash),
        'Fresh password hash does not require rehashing.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All PasswordHasher tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}