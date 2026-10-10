<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class NotificationPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the user may perform the requested notification action.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether the action is authorized.
     */
    public function can(AuthorizationContext $context): bool
    {
        $userId = $context->userId();
        $action = $context->action();

        if ($userId <= 0) {
            return false;
        }

        $isAdmin = $this->authorizationService->hasRole(
            $userId,
            RoleNames::ADMIN
        );

        return match ($action) {
            'view', 'list', 'count_unread', 'mark_read', 'mark_all_read' =>
                $this->canAccessRecipientNotifications($context, $isAdmin),
            default => false,
        };
    }

    /**
     * Restrict notification access to the authenticated recipient.
     *
     * Administrators do not receive cross-user access through this policy.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param bool $isAdmin Whether the actor has the administrator role.
     * @return bool Whether access is allowed.
     */
    private function canAccessRecipientNotifications(
        AuthorizationContext $context,
        bool $isAdmin
    ): bool {
        $recipientId = $context->attribute('recipient_id');

        if (!is_int($recipientId) || $recipientId <= 0) {
            return false;
        }

        if ($recipientId !== $context->userId()) {
            return false;
        }

        if (
            $context->action() === 'mark_read'
            && (
                !is_int($context->attribute('notification_id'))
                || $context->attribute('notification_id') <= 0
            )
        ) {
            return false;
        }

        return $isAdmin
            || $this->authorizationService->hasPermission(
                $context->userId(),
                PermissionNames::NOTIFICATIONS_VIEW
            );
    }
}