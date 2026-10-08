<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;

require_once __DIR__ . '/../bootstrap.php';

function assertCsrfTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertCsrfFalse(bool $condition, string $message): void
{
    if ($condition) {
        throw new RuntimeException($message);
    }
}

Session::start();

Session::forget('_csrf_token');

$token = Csrf::token();

assertCsrfTrue(
    $token !== '',
    'CSRF token should be generated.'
);

assertCsrfTrue(
    strlen($token) === 64,
    'CSRF token should contain 64 hexadecimal characters.'
);

assertCsrfTrue(
    Csrf::validate($token),
    'Generated CSRF token should validate successfully.'
);

assertCsrfFalse(
    Csrf::validate('invalid-token'),
    'Invalid CSRF token should be rejected.'
);

assertCsrfFalse(
    Csrf::validate(null),
    'Missing CSRF token should be rejected.'
);

assertCsrfTrue(
    Csrf::token() === $token,
    'CSRF token should remain stable until regeneration.'
);

$regeneratedToken = Csrf::regenerate();

assertCsrfTrue(
    $regeneratedToken !== $token,
    'Regenerated CSRF token should differ from the previous token.'
);

assertCsrfTrue(
    Csrf::validate($regeneratedToken),
    'Regenerated CSRF token should validate successfully.'
);

echo "PASS: CSRF token generation, validation, and regeneration.\n";