<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Csrf;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;

final class AuthService
{
    private const SESSION_USER_ID = 'auth.user_id';

    public function __construct(
        private UserRepository $userRepository,
        private PasswordHasher $passwordHasher
    ) {
    }

    /**
     * Authenticate a user using email and password.
     *
     * @param string $email User email address.
     * @param string $password Plain-text password.
     * @return User Authenticated user.
     * @throws AuthenticationException When credentials are invalid
     *                                 or the account is inactive.
     */
    public function authenticate(
        string $email,
        string $password
    ): User {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            throw $this->invalidCredentialsException();
        }

        if (!$this->passwordHasher->verify(
            $password,
            $user->getPasswordHash()
        )) {
            throw $this->invalidCredentialsException();
        }

        if (!$user->isActive()) {
            throw new AuthenticationException(
                message: 'Authentication failed.',
                errorCode: 'ACCOUNT_INACTIVE'
            );
        }

        Session::regenerate();

        Csrf::regenerate();

        Session::put(
            self::SESSION_USER_ID,
            $user->getId()
        );

        return $user;
    }

    /**
     * Log out the currently authenticated user.
     */
    public function logout(): void
    {
        Session::destroy();
    }

    /**
     * Get the currently authenticated user.
     *
     * @return User|null Authenticated user or null when the session
     *                   does not contain a valid user ID.
     */
    public function getAuthenticatedUser(): ?User
    {
        $userId = Session::get(
            self::SESSION_USER_ID
        );

        if (!$this->isValidUserId($userId)) {
            Session::forget(
                self::SESSION_USER_ID
            );

            return null;
        }

        $user = $this->userRepository->findById(
            (int) $userId
        );

        if ($user === null) {
            Session::forget(
                self::SESSION_USER_ID
            );

            return null;
        }

        return $user;
    }

    /**
     * Determine whether a valid authenticated user ID exists
     * in the current session.
     *
     * @return bool True when the session contains a valid user ID.
     */
    public function isAuthenticated(): bool
    {
        $userId = Session::get(
            self::SESSION_USER_ID
        );

        if (!$this->isValidUserId($userId)) {
            Session::forget(
                self::SESSION_USER_ID
            );

            return false;
        }

        return true;
    }

    /**
     * Determine whether a session value is a valid user ID.
     *
     * @param mixed $userId Session user ID value.
     * @return bool True when the value is an integer or numeric string
     *              representing a positive user ID.
     */
    private function isValidUserId(
        mixed $userId
    ): bool {
        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            return false;
        }

        return (int) $userId > 0;
    }

    /**
     * Create a generic invalid-credentials exception.
     *
     * This intentionally does not reveal whether the email address
     * exists in the database.
     *
     * @return AuthenticationException Invalid credentials exception.
     */
    private function invalidCredentialsException(): AuthenticationException
    {
        return new AuthenticationException(
            message: 'Invalid email or password.',
            errorCode: 'INVALID_CREDENTIALS'
        );
    }
}