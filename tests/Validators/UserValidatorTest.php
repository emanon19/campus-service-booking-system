<?php

declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Validators\UserValidator;

require dirname(__DIR__) . '/bootstrap.php';

$validator = new UserValidator();
$passed = 0;
$failed = 0;

/**
 * @param callable(): void $test Test operation.
 */
$check = static function (string $name, callable $test) use (&$passed, &$failed): void {
    try {
        $test();
        $passed++;
        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL;
    }
};

/**
 * @param callable(): void $operation Operation expected to fail validation.
 */
$expectValidationFailure = static function (callable $operation): void {
    try {
        $operation();
    } catch (ValidationException) {
        return;
    }

    throw new RuntimeException('Expected validation to fail.');
};

$check('Partial email update is valid', static function () use ($validator): void {
    $validator->validateUpdate(['email' => 'updated@example.com']);
});

$check('Phone can be cleared', static function () use ($validator): void {
    $validator->validateUpdate(['phone' => null]);
});

$check('Multiple profile fields can be updated', static function () use ($validator): void {
    $validator->validateUpdate([
        'full_name' => 'Updated User',
        'phone' => '0123456789',
    ]);
});

$check('Blank username update is rejected', static function () use (
    $validator,
    $expectValidationFailure
): void {
    $expectValidationFailure(
        static fn () => $validator->validateUpdate(['username' => '  '])
    );
});

$check('Invalid email update is rejected', static function () use (
    $validator,
    $expectValidationFailure
): void {
    $expectValidationFailure(
        static fn () => $validator->validateUpdate(['email' => 'not-an-email'])
    );
});

$check('Password updates through profile validation are rejected', static function () use (
    $validator,
    $expectValidationFailure
): void {
    $expectValidationFailure(
        static fn () => $validator->validateUpdate(['password' => 'password123'])
    );
});

$check('Short password on creation is rejected', static function () use (
    $validator,
    $expectValidationFailure
): void {
    $expectValidationFailure(
        static fn () => $validator->validateCreate([
            'username' => 'test_user',
            'email' => 'test@example.com',
            'full_name' => 'Test User',
            'password' => 'short',
        ])
    );
});

$check('Valid user creation data is accepted', static function () use ($validator): void {
    $validator->validateCreate([
        'username' => 'test_user',
        'email' => 'test@example.com',
        'full_name' => 'Test User',
        'phone' => null,
        'password' => 'secure-password-123',
        'is_active' => true,
    ]);
});

echo PHP_EOL . "Passed: {$passed}; Failed: {$failed}" . PHP_EOL;

if ($failed > 0) {
    exit(1);
}
