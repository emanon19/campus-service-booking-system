<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\UserService;

final class UserController extends Controller
{
    public function __construct(
        Request $request,
        private readonly UserService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List users with supported filters and pagination.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $actorId = $this->authenticatedUserId();

        if ($actorId === null) {
            return $this->authenticationRequired();
        }

        $query = $request->query();
        $filters = $query['filters'] ?? [];

        if (!is_array($filters)) {
            return Response::error(
                'VALIDATION_ERROR',
                'User filters must be an object.',
                ['filters' => 'Expected an object of supported filters.'],
                422
            );
        }

        foreach (['search', 'is_active'] as $field) {
            if (array_key_exists($field, $query)) {
                $filters[$field] = $query[$field];
            }
        }

        if (array_key_exists('is_active', $filters)) {
            $value = $filters['is_active'];

            if (is_string($value)) {
                $normalized = strtolower(trim($value));

                if (in_array($normalized, ['true', '1'], true)) {
                    $filters['is_active'] = true;
                } elseif (in_array($normalized, ['false', '0'], true)) {
                    $filters['is_active'] = false;
                }
            } elseif ($value === 1) {
                $filters['is_active'] = true;
            } elseif ($value === 0) {
                $filters['is_active'] = false;
            }
        }

        return Response::fromResult(
            $this->service->execute([
                'action' => 'list',
                'user_id' => $actorId,
                'filters' => $filters,
                'page' => $query['page'] ?? 1,
                'per_page' => $query['per_page'] ?? 20,
            ])
        );
    }

    /**
     * Create a user.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function store(Request $request): Response
    {
        $actorId = $this->authenticatedUserId();

        if ($actorId === null) {
            return $this->authenticationRequired();
        }

        $input = $request->only([
            'username',
            'email',
            'full_name',
            'phone',
            'password',
            'is_active',
        ]);

        $input['action'] = 'create';
        $input['user_id'] = $actorId;

        return Response::fromResult(
            $this->service->execute($input),
            201
        );
    }

    /**
     * Retrieve a user by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Target user ID.
     * @return Response API response.
     */
    public function show(Request $request, string $id): Response
    {
        $actorId = $this->authenticatedUserId();

        if ($actorId === null) {
            return $this->authenticationRequired();
        }

        if (!$this->isValidId($id)) {
            return $this->invalidId();
        }

        return Response::fromResult(
            $this->service->execute([
                'action' => 'get',
                'user_id' => $actorId,
                'target_user_id' => (int) $id,
            ])
        );
    }

    /**
     * Update editable user profile fields.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Target user ID.
     * @return Response API response.
     */
    public function update(Request $request, string $id): Response
    {
        $actorId = $this->authenticatedUserId();

        if ($actorId === null) {
            return $this->authenticationRequired();
        }

        if (!$this->isValidId($id)) {
            return $this->invalidId();
        }

        $input = $request->only([
            'username',
            'email',
            'full_name',
            'phone',
        ]);

        $input['action'] = 'update';
        $input['user_id'] = $actorId;
        $input['target_user_id'] = (int) $id;

        return Response::fromResult(
            $this->service->execute($input)
        );
    }

    /**
     * Activate a user account.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Target user ID.
     * @return Response API response.
     */
    public function activate(Request $request, string $id): Response
    {
        return $this->setActive($id, true);
    }

    /**
     * Deactivate a user account.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Target user ID.
     * @return Response API response.
     */
    public function deactivate(Request $request, string $id): Response
    {
        return $this->setActive($id, false);
    }

    /**
     * Change a user's active status.
     *
     * @param string $id Target user ID.
     * @param bool $active Desired active status.
     * @return Response API response.
     */
    private function setActive(string $id, bool $active): Response
    {
        $actorId = $this->authenticatedUserId();

        if ($actorId === null) {
            return $this->authenticationRequired();
        }

        if (!$this->isValidId($id)) {
            return $this->invalidId();
        }

        return Response::fromResult(
            $this->service->execute([
                'action' => $active ? 'activate' : 'deactivate',
                'user_id' => $actorId,
                'target_user_id' => (int) $id,
            ])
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

    /**
     * Validate a route ID.
     *
     * @param string $id Route parameter.
     * @return bool Whether the ID is a positive integer.
     */
    private function isValidId(string $id): bool
    {
        return ctype_digit($id) && (int) $id > 0;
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

    private function invalidId(): Response
    {
        return Response::error(
            'INVALID_PARAMETER',
            'User ID must be a positive integer.',
            [],
            400
        );
    }
    
}