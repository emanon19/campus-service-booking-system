<?php

declare(strict_types=1);

namespace App\Services;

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
     */
    public function getAuthenticatedUser(): ?User
    {
        $userId = Session::get(self::SESSION_USER_ID);

        if ($userId === null) {
            return null;
        }

        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            Session::forget(self::SESSION_USER_ID);

            return null;
        }

        $user = $this->userRepository->findById((int) $userId);

        if ($user === null) {
            Session::forget(self::SESSION_USER_ID);

            return null;
        }

        return $user;
    }

    /**
     * Determine whether an authenticated user exists in the session.
     */
    public function isAuthenticated(): bool
    {
        return Session::has(self::SESSION_USER_ID);
    }

    /**
     * Create a generic invalid-credentials exception.
     *
     * This intentionally does not reveal whether the email address
     * exists in the database.
     */
    private function invalidCredentialsException(): AuthenticationException
    {
        return new AuthenticationException(
            message: 'Invalid email or password.',
            errorCode: 'INVALID_CREDENTIALS'
        );
    }
}