<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\LocationService;

final class LocationController extends Controller
{
    public function __construct(
        Request $request,
        private readonly LocationService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List locations.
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
     * Get a location by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Location ID.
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
     * Create a location.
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
     * Update a location.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Location ID.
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
     * Activate a location.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Location ID.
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
     * Deactivate a location.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Location ID.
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