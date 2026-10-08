<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\TimeSlotService;
use App\Support\SearchCriteria;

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
        $query = $request->query();

        $filters = [];

        foreach ([
            'slot_date',
            'date_from',
            'date_to',
            'is_peak',
            'is_active',
        ] as $field) {
            if (array_key_exists($field, $query)) {
                $filters[$field] = $query[$field];
            }
        }

        $sortColumn = isset($query['sort'])
            ? (string) $query['sort']
            : 'slot_date';

        $sortDirection = isset($query['direction'])
            ? (string) $query['direction']
            : 'ASC';

        $criteria = new SearchCriteria(
            filters: $filters,
            sort: [
                $sortColumn => $sortDirection,
            ],
            limit: isset($query['limit'])
                ? (int) $query['limit']
                : 20,
            offset: isset($query['offset'])
                ? (int) $query['offset']
                : 0,
            search: isset($query['search'])
                ? (string) $query['search']
                : null
        );

        return Response::fromResult(
            $this->service->execute([
                'operation' => 'list',
                'user_id' => $this->authenticatedUserId(),
                'criteria' => $criteria,
            ])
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
        return Response::fromResult(
            $this->service->execute([
                'operation' => 'find',
                'user_id' => $this->authenticatedUserId(),
                'id' => $id,
            ])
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
        return Response::fromResult(
            $this->service->execute([
                'operation' => 'create',
                'user_id' => $this->authenticatedUserId(),
                'data' => $request->all(),
            ]),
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
        return Response::fromResult(
            $this->service->execute([
                'operation' => 'update',
                'user_id' => $this->authenticatedUserId(),
                'id' => $id,
                'data' => $request->all(),
            ])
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

        return Response::fromResult(
            $this->service->execute([
                'operation' => 'delete',
                'user_id' => $this->authenticatedUserId(),
                'id' => $id,
                'has_booking_reference' =>
                    (bool) ($input['has_booking_reference'] ?? false),
                'is_system_required' =>
                    (bool) ($input['is_system_required'] ?? false),
            ])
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
        return Response::fromResult(
            $this->service->execute([
                'operation' => 'activate',
                'user_id' => $this->authenticatedUserId(),
                'id' => $id,
            ])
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
        return Response::fromResult(
            $this->service->execute([
                'operation' => 'deactivate',
                'user_id' => $this->authenticatedUserId(),
                'id' => $id,
            ])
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