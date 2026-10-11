<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\RoleService;

final class RoleController extends Controller
{
    public function __construct(
        Request $request,
        private readonly RoleService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List all roles available to authorized administrators.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->authenticationRequired();
        }

        return Response::fromResult(
            $this->service->listRoles($userId)
        );
    }

    /**
     * Retrieve a role by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Role ID.
     * @return Response API response.
     */
    public function show(Request $request, string $id): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->authenticationRequired();
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            return Response::error(
                'INVALID_PARAMETER',
                'Role ID must be a positive integer.',
                [],
                400
            );
        }

        return Response::fromResult(
            $this->service->getRole($userId, (int) $id)
        );
    }

    /**
     * Retrieve roles assigned to the authenticated user.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function mine(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->authenticationRequired();
        }

        return Response::fromResult(
            $this->service->getMyRoles($userId)
        );
    }

    /**
     * Read the authenticated identity from the server-side session.
     *
     * @return int|null Authenticated user ID.
     */
    private function authenticatedUserId(): ?int
    {
        $userId = Session::get('auth.user_id');

        if (is_int($userId) && $userId > 0) {
            return $userId;
        }

        if (
            is_string($userId)
            && ctype_digit($userId)
            && (int) $userId > 0
        ) {
            return (int) $userId;
        }

        return null;
    }

    private function authenticationRequired(): Response
    {
        return Response::error(
            'AUTHENTICATION_REQUIRED',
            'Authentication required.',
            [],
            401
        );
    }
}