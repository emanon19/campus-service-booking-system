<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AvailabilityService;

final class AvailabilityController extends Controller
{
    public function __construct(
        Request $request,
        private readonly AvailabilityService $availabilityService
    ) {
        parent::__construct($request);
    }

    /**
     * Check resource availability for the requested time slot.
     *
     * @param Request $request Current HTTP request.
     * @return Response JSON availability response.
     */
    public function check(Request $request): Response
    {
        $input = [
            'resource_id' => $request->query('resource_id'),
            'time_slot_id' => $request->query('time_slot_id'),
            'booking_date' => $request->query('booking_date'),
            'user_id' => $this->authenticatedUserId(),
        ];

        return Response::fromResult(
            $this->availabilityService->execute($input)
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