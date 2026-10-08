<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\TimeSlotService;

final class TimeSlotController extends Controller
{
    public function __construct(
        Request $request,
        private readonly TimeSlotService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List time slots.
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
                    ['operation' => 'list']
                )
            )
        );
    }

    /**
     * Get a time slot by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Time slot ID.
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
                    ['operation' => 'find']
                )
            )
        );
    }

    /**
     * Create a time slot.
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
                    [
                        'operation' => 'create',
                        'user_id' => $input['user_id'],
                        'data' => $input,
                    ],
                    $input
                )
            ),
            201
        );
    }

    /**
     * Update a time slot.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Time slot ID.
     * @return Response API response.
     */
    public function update(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['id'] = $id;

        $data = $input;
        unset(
            $data['user_id'],
            $data['id']
        );

        return Response::fromResult(
            $this->service->execute(
                [
                    'operation' => 'update',
                    'user_id' => $input['user_id'],
                    'id' => $id,
                    'data' => $data,
                ]
            )
        );
    }

    /**
     * Delete a time slot.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Time slot ID.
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
                    ['operation' => 'delete']
                )
            )
        );
    }

    /**
     * Activate a time slot.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Time slot ID.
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
                    ['operation' => 'activate']
                )
            )
        );
    }

    /**
     * Deactivate a time slot.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Time slot ID.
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
                    ['operation' => 'deactivate']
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