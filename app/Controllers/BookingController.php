<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BookingService;

final class BookingController extends Controller
{
    public function __construct(
        Request $request,
        private readonly BookingService $service
    ) {
        parent::__construct($request);
    }

    /**
     * List bookings using the supplied search filters.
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
                    ['action' => 'search']
                )
            )
        );
    }

    /**
     * List bookings belonging to the authenticated user.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function mine(Request $request): Response
    {
        return Response::fromResult(
            $this->service->execute([
                'action' => 'user_list',
                'user_id' => $this->authenticatedUserId(),
            ])
        );
    }

    /**
     * Get a booking by ID.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @return Response API response.
     */
    public function show(
        Request $request,
        string $id
    ): Response {
        return Response::fromResult(
            $this->service->execute([
                'action' => 'get',
                'user_id' => $this->authenticatedUserId(),
                'booking_id' => $id,
            ])
        );
    }

    /**
     * Create a booking.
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
     * Update a booking.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @return Response API response.
     */
    public function update(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['booking_id'] = $id;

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
     * Cancel a booking.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @return Response API response.
     */
    public function cancel(
        Request $request,
        string $id
    ): Response {
        $input = $request->all();

        $input['user_id'] = $this->authenticatedUserId();
        $input['booking_id'] = $id;

        return Response::fromResult(
            $this->service->execute(
                array_merge(
                    $input,
                    ['action' => 'cancel']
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