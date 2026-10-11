<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\LocationController;
use App\Controllers\PolicyController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Controllers\TimeSlotController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Controllers\AvailabilityController;
use App\Controllers\BookingController;

use App\Controllers\BookingApprovalController;

use App\Controllers\NotificationController;

use App\Controllers\AuditLogController;

use App\Controllers\DashboardController;

/**
 * Register API routes.
 *
 * @param Router $router Application router.
 * @param AuthController $authController Authentication controller.
 * @param ResourceTypeController $resourceTypeController Resource type controller.
 * @param LocationController $locationController Location controller.
 * @param ResourceController $resourceController Resource controller.
 * @param TimeSlotController $timeSlotController Time slot controller.
 * @param PolicyController $policyController Policy controller.
 * @param AvailabilityController $availabilityController Availability controller.
 * @param BookingController $bookingController Booking controller.
 * @param BookingApprovalController $bookingApprovalController Booking approval controller.
 * @param NotificationController $notificationController Notification controller.
 * @param AuditLogController $auditLogController Audit Log controller.
 * @param DashboardController $dashboardController Dashboard controller.
 * @param AuthMiddleware $authMiddleware Authentication middleware.
 * @param CsrfMiddleware $csrfMiddleware CSRF middleware.
 */
return static function (
    Router $router,
    AuthController $authController,
    ResourceTypeController $resourceTypeController,
    LocationController $locationController,
    ResourceController $resourceController,
    TimeSlotController $timeSlotController,
    PolicyController $policyController,
    AvailabilityController $availabilityController,
    BookingController $bookingController,
    BookingApprovalController $bookingApprovalController,
    NotificationController $notificationController,
    AuditLogController $auditLogController,
    DashboardController $dashboardController,
    AuthMiddleware $authMiddleware,
    CsrfMiddleware $csrfMiddleware
): void {
    $router->post(
        '/api/auth/login',
        [$authController, 'login'],
        [$csrfMiddleware]
    );

    $router->post(
        '/api/auth/logout',
        [$authController, 'logout'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/auth/me',
        [$authController, 'me']
    );

    $router->get(
        '/api/resource-types',
        [$resourceTypeController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/resource-types/{id}',
        [$resourceTypeController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/resource-types',
        [$resourceTypeController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/resource-types/{id}',
        [$resourceTypeController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/resource-types/{id}/activate',
        [$resourceTypeController, 'activate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/resource-types/{id}/deactivate',
        [$resourceTypeController, 'deactivate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/locations',
        [$locationController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/locations/{id}',
        [$locationController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/locations',
        [$locationController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/locations/{id}',
        [$locationController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/locations/{id}/activate',
        [$locationController, 'activate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/locations/{id}/deactivate',
        [$locationController, 'deactivate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/resources',
        [$resourceController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/resources/{id}',
        [$resourceController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/resources',
        [$resourceController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/resources/{id}',
        [$resourceController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->delete(
        '/api/resources/{id}',
        [$resourceController, 'destroy'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/resources/{id}/deactivate',
        [$resourceController, 'deactivate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/resources/{id}/activate',
        [$resourceController, 'activate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/time-slots',
        [$timeSlotController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/time-slots/{id}',
        [$timeSlotController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/time-slots',
        [$timeSlotController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/time-slots/{id}',
        [$timeSlotController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->delete(
        '/api/time-slots/{id}',
        [$timeSlotController, 'destroy'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/time-slots/{id}/activate',
        [$timeSlotController, 'activate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/time-slots/{id}/deactivate',
        [$timeSlotController, 'deactivate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/availability',
        [$availabilityController, 'check'],
        [$authMiddleware]
    );

        $router->get(
        '/api/bookings',
        [$bookingController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/bookings/mine',
        [$bookingController, 'mine'],
        [$authMiddleware]
    );

    $router->get(
        '/api/bookings/{id}',
        [$bookingController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/bookings',
        [$bookingController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/bookings/{id}',
        [$bookingController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/bookings/{id}/cancel',
        [$bookingController, 'cancel'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );


    $router->get(
        '/api/approvals',
        [$bookingApprovalController, 'index'],
        [$authMiddleware]
    );

    $router->post(
        '/api/approvals/{id}/approve',
        [$bookingApprovalController, 'approve'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->post(
        '/api/approvals/{id}/reject',
        [$bookingApprovalController, 'reject'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/policies',
        [$policyController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/policies/key/{key}',
        [$policyController, 'showByKey'],
        [$authMiddleware]
    );

    $router->get(
        '/api/policies/{id}',
        [$policyController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/policies',
        [$policyController, 'store'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->put(
        '/api/policies/{id}',
        [$policyController, 'update'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->delete(
        '/api/policies/{id}',
        [$policyController, 'destroy'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/policies/{id}/activate',
        [$policyController, 'activate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/policies/{id}/deactivate',
        [$policyController, 'deactivate'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/notifications',
        [$notificationController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/notifications/unread-count',
        [$notificationController, 'unreadCount'],
        [$authMiddleware]
    );

    $router->patch(
        '/api/notifications/read-all',
        [$notificationController, 'markAllAsRead'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->patch(
        '/api/notifications/{id}/read',
        [$notificationController, 'markAsRead'],
        [
            $authMiddleware,
            $csrfMiddleware,
        ]
    );

    $router->get(
        '/api/admin/audit-logs',
        [$auditLogController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/dashboard',
        [$dashboardController, 'index'],
        [$authMiddleware]
    );
};