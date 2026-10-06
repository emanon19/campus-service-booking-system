<?php

declare(strict_types=1);

namespace App\Security;

final class PasswordHasher
{
    /**
     * Hash a plain-text password using PHP's default password algorithm.
     */
    public function hash(string $password): string
    {
        return password_hash(
            $password,
            PASSWORD_DEFAULT
        );
    }

    /**
     * Verify a plain-text password against a stored password hash.
     */
    public function verify(
        string $password,
        string $hash
    ): bool {
        return password_verify(
            $password,
            $hash
        );
    }

    /**
     * Determine whether a stored password hash should be regenerated.
     */
    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash(
            $hash,
            PASSWORD_DEFAULT
        );
    }
}