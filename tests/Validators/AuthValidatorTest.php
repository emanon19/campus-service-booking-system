<?php

declare(strict_types=1);

use App\Validators\AuthValidator;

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
    $validator = new AuthValidator();

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => 'CorrectPassword123!',
    ]);

    check(
        $errors === [],
        'Valid login credentials pass validation.'
    );

    $errors = $validator->validateLogin([]);

    check(
        isset($errors['email']),
        'Missing email is rejected.'
    );

    check(
        isset($errors['password']),
        'Missing password is rejected.'
    );

    $errors = $validator->validateLogin([
        'email' => 'invalid-email',
        'password' => 'CorrectPassword123!',
    ]);

    check(
        isset($errors['email']),
        'Invalid email format is rejected.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => 'short',
    ]);

    check(
        isset($errors['password']),
        'Password shorter than eight characters is rejected.'
    );

    $errors = $validator->validateLogin([
        'email' => '   ',
        'password' => 'CorrectPassword123!',
    ]);

    check(
        isset($errors['email']),
        'Whitespace-only email is rejected.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => '',
    ]);

    check(
        isset($errors['password']),
        'Empty password is rejected.'
    );

    $errors = $validator->validateLogin([
        'email' => 'user@example.com',
        'password' => '12345678',
    ]);

    check(
        $errors === [],
        'Eight-character password passes minimum length validation.'
    );

    foreach ($results as $message) {
        echo "PASS: {$message}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All AuthValidator tests passed." . PHP_EOL;
} catch (Throwable $exception) {
    echo $exception->getMessage() . PHP_EOL;

    exit(1);
}