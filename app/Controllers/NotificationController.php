<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\NotificationService;
use InvalidArgumentException;

final class NotificationController
{
    public function __construct(
        private readonly Request $request,
        private readonly NotificationService $notificationService
    ) {
    }

    /**
     * List notifications for the authenticated user.
     *
     * @param Request $request Current HTTP request.
     */
    public function index(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->unauthenticatedResponse();
        }

        try {
            return Response::fromResult(
                $this->notificationService->execute([
                    'action' => 'list',
                    'user_id' => $userId,
                    'page' => $_GET['page'] ?? 1,
                    'per_page' => $_GET['per_page'] ?? 20,
                ])
            );
        } catch (InvalidArgumentException $exception) {
            return Response::error(
                'VALIDATION_ERROR',
                $exception->getMessage(),
                [],
                422
            );
        }
    }

    /**
     * Get the authenticated user's unread notification count.
     *
     * @param Request $request Current HTTP request.
     */
    public function unreadCount(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->unauthenticatedResponse();
        }

        return Response::fromResult(
            $this->notificationService->execute([
                'action' => 'count_unread',
                'user_id' => $userId,
            ])
        );
    }

    /**
     * Mark one notification as read for the authenticated user.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Notification identifier from the route.
     */
    public function markAsRead(
        Request $request,
        string $id
    ): Response {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->unauthenticatedResponse();
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            return Response::error(
                'INVALID_PARAMETER',
                'Notification ID must be a positive integer.',
                [],
                400
            );
        }

        return Response::fromResult(
            $this->notificationService->execute([
                'action' => 'mark_read',
                'user_id' => $userId,
                'notification_id' => (int) $id,
            ])
        );
    }

    /**
     * Mark all unread notifications as read for the authenticated user.
     *
     * @param Request $request Current HTTP request.
     */
    public function markAllAsRead(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if ($userId === null) {
            return $this->unauthenticatedResponse();
        }

        return Response::fromResult(
            $this->notificationService->execute([
                'action' => 'mark_all_read',
                'user_id' => $userId,
            ])
        );
    }

    /**
     * Resolve the user ID exclusively from server-side session data.
     */
    private function authenticatedUserId(): ?int
    {
        $candidates = [
            $_SESSION['user_id'] ?? null,
            $_SESSION['user']['id'] ?? null,
            $_SESSION['auth']['user_id'] ?? null,
            $_SESSION['auth']['id'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (
                (is_int($candidate) || (
                    is_string($candidate)
                    && ctype_digit($candidate)
                ))
                && (int) $candidate > 0
            ) {
                return (int) $candidate;
            }
        }

        return null;
    }

    /**
     * Return the standard authentication error response.
     */
    private function unauthenticatedResponse(): Response
    {
        return Response::error(
            'AUTHENTICATION_REQUIRED',
            'Authentication is required.',
            [],
            401
        );
    }
}