<?php

declare(strict_types=1);

namespace App\Security;

final class PermissionNames
{
    public const USERS_VIEW = 'users.view';
    public const USERS_CREATE = 'users.create';
    public const USERS_UPDATE = 'users.update';
    public const USERS_DELETE = 'users.delete';

    public const ROLES_VIEW = 'roles.view';
    public const ROLES_ASSIGN = 'roles.assign';

    public const RESOURCES_VIEW = 'resources.view';
    public const RESOURCES_CREATE = 'resources.create';
    public const RESOURCES_UPDATE = 'resources.update';
    public const RESOURCES_DELETE = 'resources.delete';

    public const RESOURCE_TYPES_VIEW = 'resource_types.view';
    public const RESOURCE_TYPES_CREATE = 'resource_types.create';
    public const RESOURCE_TYPES_UPDATE = 'resource_types.update';
    public const RESOURCE_TYPES_DELETE = 'resource_types.delete';

    public const LOCATIONS_VIEW = 'locations.view';
    public const LOCATIONS_CREATE = 'locations.create';
    public const LOCATIONS_UPDATE = 'locations.update';
    public const LOCATIONS_DELETE = 'locations.delete';

    public const TIME_SLOTS_VIEW = 'time_slots.view';
    public const TIME_SLOTS_CREATE = 'time_slots.create';
    public const TIME_SLOTS_UPDATE = 'time_slots.update';
    public const TIME_SLOTS_DELETE = 'time_slots.delete';

    public const BOOKINGS_VIEW = 'bookings.view';
    public const BOOKINGS_CREATE = 'bookings.create';
    public const BOOKINGS_UPDATE = 'bookings.update';
    public const BOOKINGS_CANCEL = 'bookings.cancel';
    public const BOOKINGS_APPROVE = 'bookings.approve';
    public const BOOKINGS_REJECT = 'bookings.reject';

    public const APPROVALS_VIEW = 'approvals.view';
    public const APPROVALS_APPROVE = 'approvals.approve';
    public const APPROVALS_REJECT = 'approvals.reject';

    public const NOTIFICATIONS_VIEW = 'notifications.view';
    public const NOTIFICATIONS_MANAGE = 'notifications.manage';

    public const AUDIT_LOGS_VIEW = 'audit_logs.view';

    public const REPORTS_VIEW = 'reports.view';
    public const REPORTS_EXPORT = 'reports.export';

    public const SYSTEM_SETTINGS_VIEW = 'system_settings.view';
    public const SYSTEM_SETTINGS_UPDATE = 'system_settings.update';

    private function __construct()
    {
    }
}