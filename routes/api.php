<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\AvailabilityController;
use App\Controllers\BookingApprovalController;
use App\Controllers\BookingController;
use App\Controllers\DashboardController;
use App\Controllers\LocationController;
use App\Controllers\NotificationController;
use App\Controllers\PolicyController;
use App\Controllers\ReportController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Controllers\RoleController;
use App\Controllers\TimeSlotController;
use App\Controllers\UserController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\AuthorizationService;

/**
 * Register API routes and their access requirements.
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
 * @param AuditLogController $auditLogController Audit log controller.
 * @param DashboardController $dashboardController Dashboard controller.
 * @param UserController $userController User controller.
 * @param RoleController $roleController Role controller.
 * @param AuthMiddleware $authMiddleware Authentication middleware.
 * @param CsrfMiddleware $csrfMiddleware CSRF middleware.
 * @param ReportController $reportController Report controller.
 * @param AuthorizationService $authorizationService Authorization service.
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
    UserController $userController,
    RoleController $roleController,
    AuthMiddleware $authMiddleware,
    CsrfMiddleware $csrfMiddleware,
    ReportController $reportController,
    AuthorizationService $authorizationService
): void {
    $adminRoleMiddleware = new RoleMiddleware(
        $authorizationService,
        ['admin']
    );

    /** @param string $permission Required permission name. */
    $permission = static fn (string $permission): PermissionMiddleware =>
        new PermissionMiddleware($authorizationService, [$permission]);

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    $router->post('/api/auth/login', [$authController, 'login'], [$csrfMiddleware]);
    $router->post('/api/auth/logout', [$authController, 'logout'], [$authMiddleware, $csrfMiddleware]);
    $router->get('/api/auth/me', [$authController, 'me'], [$authMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */

    $router->get('/api/users', [$userController, 'index'], [$authMiddleware, $permission('users.view')]);
    $router->post('/api/users', [$userController, 'store'], [$authMiddleware, $adminRoleMiddleware, $permission('users.create'), $csrfMiddleware]);
    $router->get('/api/users/{id}', [$userController, 'show'], [$authMiddleware, $permission('users.view')]);
    $router->put('/api/users/{id}', [$userController, 'update'], [$authMiddleware, $permission('users.update'), $csrfMiddleware]);
    $router->patch('/api/users/{id}', [$userController, 'update'], [$authMiddleware, $permission('users.update'), $csrfMiddleware]);
    $router->patch('/api/users/{id}/activate', [$userController, 'activate'], [$authMiddleware, $adminRoleMiddleware, $permission('users.update'), $csrfMiddleware]);
    $router->patch('/api/users/{id}/deactivate', [$userController, 'deactivate'], [$authMiddleware, $adminRoleMiddleware, $permission('users.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    */

    $router->get('/api/roles', [$roleController, 'index'], [$authMiddleware, $adminRoleMiddleware, $permission('roles.view')]);
    $router->get('/api/roles/mine', [$roleController, 'mine'], [$authMiddleware]);
    $router->get('/api/roles/{id}', [$roleController, 'show'], [$authMiddleware, $adminRoleMiddleware, $permission('roles.view')]);

    /*
    |--------------------------------------------------------------------------
    | Resource types
    |--------------------------------------------------------------------------
    */

    $router->get('/api/resource-types', [$resourceTypeController, 'index'], [$authMiddleware, $permission('resource_types.view')]);
    $router->get('/api/resource-types/{id}', [$resourceTypeController, 'show'], [$authMiddleware, $permission('resource_types.view')]);
    $router->post('/api/resource-types', [$resourceTypeController, 'store'], [$authMiddleware, $adminRoleMiddleware, $permission('resource_types.create'), $csrfMiddleware]);
    $router->put('/api/resource-types/{id}', [$resourceTypeController, 'update'], [$authMiddleware, $adminRoleMiddleware, $permission('resource_types.update'), $csrfMiddleware]);
    $router->patch('/api/resource-types/{id}/activate', [$resourceTypeController, 'activate'], [$authMiddleware, $adminRoleMiddleware, $permission('resource_types.update'), $csrfMiddleware]);
    $router->patch('/api/resource-types/{id}/deactivate', [$resourceTypeController, 'deactivate'], [$authMiddleware, $adminRoleMiddleware, $permission('resource_types.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Locations
    |--------------------------------------------------------------------------
    */

    $router->get('/api/locations', [$locationController, 'index'], [$authMiddleware, $permission('locations.view')]);
    $router->get('/api/locations/{id}', [$locationController, 'show'], [$authMiddleware, $permission('locations.view')]);
    $router->post('/api/locations', [$locationController, 'store'], [$authMiddleware, $adminRoleMiddleware, $permission('locations.create'), $csrfMiddleware]);
    $router->put('/api/locations/{id}', [$locationController, 'update'], [$authMiddleware, $adminRoleMiddleware, $permission('locations.update'), $csrfMiddleware]);
    $router->patch('/api/locations/{id}/activate', [$locationController, 'activate'], [$authMiddleware, $adminRoleMiddleware, $permission('locations.update'), $csrfMiddleware]);
    $router->patch('/api/locations/{id}/deactivate', [$locationController, 'deactivate'], [$authMiddleware, $adminRoleMiddleware, $permission('locations.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    */

    $router->get('/api/resources', [$resourceController, 'index'], [$authMiddleware, $permission('resources.view')]);
    $router->get('/api/resources/{id}', [$resourceController, 'show'], [$authMiddleware, $permission('resources.view')]);
    $router->post('/api/resources', [$resourceController, 'store'], [$authMiddleware, $permission('resources.create'), $csrfMiddleware]);
    $router->put('/api/resources/{id}', [$resourceController, 'update'], [$authMiddleware, $permission('resources.update'), $csrfMiddleware]);
    $router->delete('/api/resources/{id}', [$resourceController, 'destroy'], [$authMiddleware, $permission('resources.delete'), $csrfMiddleware]);
    $router->patch('/api/resources/{id}/deactivate', [$resourceController, 'deactivate'], [$authMiddleware, $permission('resources.update'), $csrfMiddleware]);
    $router->patch('/api/resources/{id}/activate', [$resourceController, 'activate'], [$authMiddleware, $permission('resources.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Time slots
    |--------------------------------------------------------------------------
    */

    $router->get('/api/time-slots', [$timeSlotController, 'index'], [$authMiddleware, $permission('time_slots.view')]);
    $router->get('/api/time-slots/{id}', [$timeSlotController, 'show'], [$authMiddleware, $permission('time_slots.view')]);
    $router->post('/api/time-slots', [$timeSlotController, 'store'], [$authMiddleware, $adminRoleMiddleware, $permission('time_slots.create'), $csrfMiddleware]);
    $router->put('/api/time-slots/{id}', [$timeSlotController, 'update'], [$authMiddleware, $adminRoleMiddleware, $permission('time_slots.update'), $csrfMiddleware]);
    $router->delete('/api/time-slots/{id}', [$timeSlotController, 'destroy'], [$authMiddleware, $adminRoleMiddleware, $permission('time_slots.delete'), $csrfMiddleware]);
    $router->patch('/api/time-slots/{id}/activate', [$timeSlotController, 'activate'], [$authMiddleware, $adminRoleMiddleware, $permission('time_slots.update'), $csrfMiddleware]);
    $router->patch('/api/time-slots/{id}/deactivate', [$timeSlotController, 'deactivate'], [$authMiddleware, $adminRoleMiddleware, $permission('time_slots.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Availability
    |--------------------------------------------------------------------------
    */

    $router->get('/api/availability', [$availabilityController, 'check'], [$authMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Bookings
    |--------------------------------------------------------------------------
    */

    $router->get('/api/bookings', [$bookingController, 'index'], [$authMiddleware, $permission('bookings.view')]);
    $router->get('/api/bookings/mine', [$bookingController, 'mine'], [$authMiddleware]);
    $router->get('/api/bookings/{id}', [$bookingController, 'show'], [$authMiddleware, $permission('bookings.view')]);
    $router->post('/api/bookings', [$bookingController, 'store'], [$authMiddleware, $permission('bookings.create'), $csrfMiddleware]);
    $router->put('/api/bookings/{id}', [$bookingController, 'update'], [$authMiddleware, $permission('bookings.update'), $csrfMiddleware]);
    $router->patch('/api/bookings/{id}/cancel', [$bookingController, 'cancel'], [$authMiddleware, $permission('bookings.cancel'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Approvals
    |--------------------------------------------------------------------------
    */

    $router->get('/api/approvals', [$bookingApprovalController, 'index'], [$authMiddleware, $permission('approvals.view')]);
    $router->post('/api/approvals/{id}/approve', [$bookingApprovalController, 'approve'], [$authMiddleware, $permission('approvals.approve'), $csrfMiddleware]);
    $router->post('/api/approvals/{id}/reject', [$bookingApprovalController, 'reject'], [$authMiddleware, $permission('approvals.reject'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    */

    $router->get('/api/policies', [$policyController, 'index'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.view')]);
    $router->get('/api/policies/key/{key}', [$policyController, 'showByKey'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.view')]);
    $router->get('/api/policies/{id}', [$policyController, 'show'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.view')]);
    $router->post('/api/policies', [$policyController, 'store'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.update'), $csrfMiddleware]);
    $router->put('/api/policies/{id}', [$policyController, 'update'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.update'), $csrfMiddleware]);
    $router->delete('/api/policies/{id}', [$policyController, 'destroy'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.update'), $csrfMiddleware]);
    $router->patch('/api/policies/{id}/activate', [$policyController, 'activate'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.update'), $csrfMiddleware]);
    $router->patch('/api/policies/{id}/deactivate', [$policyController, 'deactivate'], [$authMiddleware, $adminRoleMiddleware, $permission('system_settings.update'), $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    $router->get('/api/notifications', [$notificationController, 'index'], [$authMiddleware]);
    $router->get('/api/notifications/unread-count', [$notificationController, 'unreadCount'], [$authMiddleware]);
    $router->patch('/api/notifications/read-all', [$notificationController, 'markAllAsRead'], [$authMiddleware, $csrfMiddleware]);
    $router->patch('/api/notifications/{id}/read', [$notificationController, 'markAsRead'], [$authMiddleware, $csrfMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Administration and dashboard
    |--------------------------------------------------------------------------
    */

    $router->get('/api/admin/audit-logs', [$auditLogController, 'index'], [$authMiddleware, $adminRoleMiddleware, $permission('audit_logs.view')]);
    $router->get('/api/dashboard', [$dashboardController, 'index'], [$authMiddleware]);

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    $router->get('/api/reports', [$reportController, 'index'], [$authMiddleware, $permission('reports.view')]);
    $router->get('/api/reports/export/excel', [$reportController, 'exportExcel'], [$authMiddleware, $permission('reports.export')]);
    $router->get('/api/reports/export/pdf', [$reportController, 'exportPdf'], [$authMiddleware, $permission('reports.export')]);
};