<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\AuthService;
use App\Validators\AuthValidator;

final class AuthController extends Controller
{
    public function __construct(
        Request $request,
        private AuthService $authService,
        private AuthValidator $authValidator
    ) {
        parent::__construct($request);
    }

    /**
     * Authenticate the user.
     *
     * @return Response Authentication result.
     */
    public function login(): Response
    {
        $input = $this->request()->only([
            'email',
            'password',
        ]);

        $errors = $this->authValidator->validateLogin($input);

        if ($errors !== []) {
            return Response::error(
                'VALIDATION_ERROR',
                'The provided login data is invalid.',
                $errors,
                422
            );
        }

        $user = $this->authService->authenticate(
            trim((string) $input['email']),
            (string) $input['password']
        );

        return Response::success([
            'user' => $this->safeUserData($user),
            'redirect_url' => '/dashboard',
        ]);
    }

    /**
     * Log out the currently authenticated user.
     *
     * @return Response Logout result.
     */
    public function logout(): Response
    {
        $this->authService->logout();

        return Response::success([
            'message' => 'Logout successful.',
        ]);
    }

    /**
     * Return the currently authenticated user.
     *
     * @return Response Current authenticated user or 401 response.
     */
    public function me(): Response
    {
        $user = $this->authService->getAuthenticatedUser();

        if ($user === null) {
            return Response::error(
                'AUTHENTICATION_REQUIRED',
                'Authentication required.',
                [],
                401
            );
        }

        return Response::success([
            'user' => $this->safeUserData($user),
        ]);
    }

    /**
     * Convert a User entity into safe API response data.
     *
     * @param User $user Authenticated user.
     * @return array<string, int|string> Safe user data.
     */
    private function safeUserData(User $user): array
    {
        return [
            'id' => $user->getId(),
            'name' => $user->getFullName(),
            'email' => $user->getEmail(),
            'status' => $user->isActive()
                ? 'active'
                : 'inactive',
        ];
    }
}