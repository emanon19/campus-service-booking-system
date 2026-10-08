<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ResourceService;

final class ResourceController extends Controller
{
    public function __construct(
        Request $request,
        private readonly ResourceService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List resources.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $input = $request->query();

        $input['user_id'] = $this->authenticatedUserId();

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'list']
                )
            )
        );
    }

    /**
     * Get a resource by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response API response.
     */
    public function show(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'view']
                )
            )
        );
    }

    /**
     * Create a resource.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function store(Request $request): Response
    {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'create']
                )
            ),
            201
        );
    }

    /**
     * Update a resource.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response API response.
     */
    public function update(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'update']
                )
            )
        );
    }

    /**
     * Delete a resource.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response API response.
     */
    public function destroy(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'delete']
                )
            )
        );
    }

    /**
     * Deactivate a resource.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response API response.
     */
    public function deactivate(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'deactivate']
                )
            )
        );
    }

    /**
     * Activate a resource.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response API response.
     */
    public function activate(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();
        
        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'activate']
                )
            )
        );
    }

    /**
     * Get the authenticated user ID from the session.
     *
     * @return int Authenticated user ID.
     */
    private function authenticatedUserId(): int
    {
        $userId = Session::get('auth.user_id');

        if (
            is_int($userId)
            && $userId > 0
        ) {
            return $userId;
        }

        if (
            is_string($userId)
            && ctype_digit($userId)
            && (int) $userId > 0
        ) {
            return (int) $userId;
        }

        return 0;
    }
}