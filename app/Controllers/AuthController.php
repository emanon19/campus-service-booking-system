<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function __construct(
        Request $request,
        private AuthService $authService
    ) {
        parent::__construct($request);
    }

    /**
     * Authenticate the user.
     *
     * Validation is intentionally handled by AuthValidator
     * in Phase 6.11.
     *
     * @return Response Authentication result.
     */
    public function login(): Response
    {
        $input = $this->request()->only([
            'email',
            'password',
        ]);

        $user = $this->authService->authenticate(
            (string) ($input['email'] ?? ''),
            (string) ($input['password'] ?? '')
        );

        return $this->json([
            'user' => $this->safeUserData($user),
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

        return $this->json([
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
                'UNAUTHENTICATED',
                'Authentication required.',
                [],
                401
            );
        }

        return $this->json([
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