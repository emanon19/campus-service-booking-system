<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BookingApprovalService;

final class BookingApprovalController extends Controller
{
    public function __construct(
        Request $request,
        private readonly BookingApprovalService $service
    ) {
        parent::__construct($request);
    }

    /**
     * Approve a pending booking.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @return Response API response.
     */
    public function approve(
        Request $request,
        string $id
    ): Response {
        return $this->decide(
            $request,
            $id,
            'approve'
        );
    }

    /**
     * Reject a pending booking.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @return Response API response.
     */
    public function reject(
        Request $request,
        string $id
    ): Response {
        return $this->decide(
            $request,
            $id,
            'reject'
        );
    }

    /**
     * Execute an approval decision for the authenticated user.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Booking ID.
     * @param string $action Decision action.
     * @return Response API response.
     */
    private function decide(
        Request $request,
        string $id,
        string $action
    ): Response {
        $userId = $this->authenticatedUserId();

        if ($userId <= 0) {
            return Response::error(
                'AUTHENTICATION_REQUIRED',
                'Authentication is required.',
                [],
                401
            );
        }

        $input = $request->all();

        return Response::fromResult(
            $this->service->execute([
                'action' => $action,
                'user_id' => $userId,
                'booking_id' => $id,
                'comment' => $input['comment'] ?? null,
            ])
        );
    }

    /**
     * Get the authenticated user ID from the session.
     *
     * @return int Authenticated user ID, or zero when unavailable.
     */
    private function authenticatedUserId(): int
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

        return 0;
    }

    /**
     * List pending approvals visible to the authenticated user.
     *
     * @param Request $request HTTP request.
     * @return Response
     */
    public function index(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId <= 0) {
            return Response::error(
                'AUTHENTICATION_REQUIRED',
                'Authentication is required.',
                [],
                401
            );
        }

        return Response::fromResult(
            $this->service->pendingQueue($userId)
        );
    }
}