<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    private const TOKEN_LENGTH = 32;

    /**
     * Get the current CSRF token.
     *
     * A token is generated lazily and stored in the session.
     */
    public static function token(): string
    {
        Session::start();

        $token = Session::get(self::SESSION_KEY);

        if (
            is_string($token)
            && $token !== ''
        ) {
            return $token;
        }

        $token = self::generateToken();

        Session::put(
            self::SESSION_KEY,
            $token
        );

        return $token;
    }

    /**
     * Regenerate the CSRF token.
     *
     * This can be used after authentication/session
     * regeneration or whenever a new token is required.
     */
    public static function regenerate(): string
    {
        Session::start();

        $token = self::generateToken();

        Session::put(
            self::SESSION_KEY,
            $token
        );

        return $token;
    }

    /**
     * Validate a token against the session token.
     */
    public static function validate(
        ?string $token
    ): bool {
        if (
            $token === null
            || $token === ''
        ) {
            return false;
        }

        Session::start();

        $sessionToken = Session::get(
            self::SESSION_KEY
        );

        if (
            !is_string($sessionToken)
            || $sessionToken === ''
        ) {
            return false;
        }

        return hash_equals(
            $sessionToken,
            $token
        );
    }

    /**
     * Require a valid CSRF token.
     *
     * Throws RuntimeException for now.
     * A dedicated exception will be introduced later
     * when the exception layer is implemented.
     */
    public static function verify(
        ?string $token
    ): void {
        if (!self::validate($token)) {
            throw new RuntimeException(
                'Invalid CSRF token.'
            );
        }
    }

    /**
     * Read the token from the current request.
     *
     * Supported locations:
     * 1. X-CSRF-TOKEN header
     * 2. _token request input
     */
    public static function tokenFromRequest(
        Request $request
    ): ?string {
        $headerToken = $request->header(
            'X-CSRF-TOKEN'
        );

        if (
            is_string($headerToken)
            && $headerToken !== ''
        ) {
            return $headerToken;
        }

        $inputToken = $request->input(
            '_token'
        );

        return is_string($inputToken)
            ? $inputToken
            : null;
    }

    /**
     * Generate a cryptographically secure token.
     */
    private static function generateToken(): string
    {
        try {
            return bin2hex(
                random_bytes(self::TOKEN_LENGTH)
            );
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Unable to generate CSRF token.',
                0,
                $exception
            );
        }
    }
}