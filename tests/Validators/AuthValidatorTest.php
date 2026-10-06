<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Validators\AuthValidator;

$validator = new AuthValidator();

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
    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    check(
        $errors === [],
        'Valid login data passes validation.'
    );

    $errors = $validator->validateLogin([]);

    check(
        isset($errors['email']),
        'Missing email produces an email validation error.'
    );

    check(
        isset($errors['password']),
        'Missing password produces a password validation error.'
    );

    $errors = $validator->validateLogin([
        'email' => 'invalid-email',
        'password' => 'password123',
    ]);

    check(
        isset($errors['email']),
        'Invalid email format produces an email validation error.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => 'short',
    ]);

    check(
        isset($errors['password']),
        'Password shorter than 8 characters produces a password validation error.'
    );

    $errors = $validator->validateLogin([
        'email' => '   ',
        'password' => 'password123',
    ]);

    check(
        isset($errors['email']),
        'Whitespace-only email produces an email validation error.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => '',
    ]);

    check(
        isset($errors['password']),
        'Empty password produces a password validation error.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => '12345678',
    ]);

    check(
        $errors === [],
        'An 8-character password passes minimum-length validation.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All Phase 6.11 AuthValidator tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
}