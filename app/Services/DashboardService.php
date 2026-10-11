<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\DashboardRepository;
use App\Repositories\NotificationRepository;
use App\Security\RoleNames;

final class DashboardService
{
    public function __construct(
        private readonly DashboardRepository $dashboardRepository,
        private readonly NotificationRepository $notificationRepository,
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Build the dashboard payload for the authenticated user.
     *
     * @param int $userId Authenticated user ID.
     * @return Result Dashboard data or an authorization failure.
     */
    public function dashboard(int $userId): Result
    {
        if ($userId <= 0) {
            return Result::failure(
                'Authentication is required.',
                'AUTHENTICATION_REQUIRED'
            );
        }

        $roles = [];

        foreach (
            [
                RoleNames::USER,
                RoleNames::SUPERVISOR,
                RoleNames::ADMIN,
            ] as $role
        ) {
            if ($this->authorizationService->hasRole($userId, $role)) {
                $roles[] = $role;
            }
        }

        if ($roles === []) {
            return Result::failure(
                'You are not authorized to access the dashboard.',
                'FORBIDDEN'
            );
        }

        $unreadNotifications = $this->notificationRepository
            ->countUnreadByUserId($userId);

        if (in_array(RoleNames::ADMIN, $roles, true)) {
            return Result::success([
                'dashboard_role' => RoleNames::ADMIN,
                'roles' => $roles,
                'metrics' => [
                    'bookings_by_status' => $this->dashboardRepository
                        ->countBookingsByStatus(),
                    'approvals_by_status' => $this->dashboardRepository
                        ->countApprovalsByStatus(),
                    'pending_approvals' => $this->dashboardRepository
                        ->countPendingApprovals(),
                    'resources' => $this->dashboardRepository
                        ->countResources(),
                    'users' => $this->dashboardRepository
                        ->countUsersByRole(),
                    'unread_notifications' => $unreadNotifications,
                ],
                'pending_approval_items' => $this->dashboardRepository
                    ->findPendingApprovalsForAdmin(),
                'recent_bookings' => $this->dashboardRepository
                    ->findRecentBookings(),
            ]);
        }

        if (in_array(RoleNames::SUPERVISOR, $roles, true)) {
            return Result::success([
                'dashboard_role' => RoleNames::SUPERVISOR,
                'roles' => $roles,
                'metrics' => [
                    'bookings_by_status' => $this->dashboardRepository
                        ->countBookingsByStatus(
                            supervisorId: $userId
                        ),
                    'approvals_by_status' => $this->dashboardRepository
                        ->countApprovalsByStatus($userId),
                    'pending_approvals' => $this->dashboardRepository
                        ->countPendingApprovals($userId),
                    'unread_notifications' => $unreadNotifications,
                ],
                'pending_approval_items' => $this->dashboardRepository
                    ->findPendingApprovalsForSupervisor($userId),
                'recent_approval_decisions' => $this->dashboardRepository
                    ->findRecentApprovalDecisionsForSupervisor($userId),
                'recent_bookings' => $this->dashboardRepository
                    ->findRecentBookings(
                        supervisorId: $userId
                    ),
            ]);
        }

        return Result::success([
            'dashboard_role' => RoleNames::USER,
            'roles' => $roles,
            'metrics' => [
                'bookings_by_status' => $this->dashboardRepository
                    ->countBookingsByStatus(userId: $userId),
                'unread_notifications' => $unreadNotifications,
            ],
            'upcoming_bookings' => $this->dashboardRepository
                ->findUpcomingBookingsForUser($userId),
            'recent_bookings' => $this->dashboardRepository
                ->findRecentBookings(userId: $userId),
        ]);
    }
}