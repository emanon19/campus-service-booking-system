<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

$tests = [
    'Security/PasswordHasherTest.php',
    'Validators/AuthValidatorTest.php',
    'Services/AuthServiceTest.php',
    'Services/AuthLogoutTest.php',
    'Services/AuthMeTest.php',
    'Middleware/AuthMiddlewareTest.php',
    'Core/ExceptionHandlerAuthenticationTest.php',
    'Core/SessionSecurityTest.php',
];

$basePath = __DIR__;

$failed = false;

echo "============================================================"
    . PHP_EOL;
echo "Phase 6.20 - Authentication Test Suite"
    . PHP_EOL;
echo "============================================================"
    . PHP_EOL;

foreach ($tests as $test) {
    $path = $basePath . '/' . $test;

    echo PHP_EOL;
    echo "Running: {$test}"
        . PHP_EOL;
    echo "------------------------------------------------------------"
        . PHP_EOL;

    if (!is_file($path)) {
        echo "FAIL: Test file not found: {$path}"
            . PHP_EOL;

        $failed = true;

        continue;
    }

    $command = escapeshellarg(PHP_BINARY)
        . ' '
        . escapeshellarg($path);

    passthru(
        $command,
        $exitCode
    );

    if ($exitCode !== 0) {
        $failed = true;

        echo PHP_EOL;
        echo "FAILED: {$test}"
            . PHP_EOL;
    } else {
        echo "PASSED: {$test}"
            . PHP_EOL;
    }
}

echo PHP_EOL;
echo "============================================================"
    . PHP_EOL;

if ($failed) {
    echo "Phase 6.20 Authentication Test Suite FAILED."
        . PHP_EOL;

    exit(1);
}

echo "Phase 6.20 Authentication Test Suite PASSED."
    . PHP_EOL;

exit(0);