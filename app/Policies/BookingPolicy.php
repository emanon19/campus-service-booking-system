<?php

declare(strict_types=1);

namespace App\Policies;

use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class BookingPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the authenticated user may perform the action.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the action is authorized.
     */
    public function can(
        AuthorizationContext $context
    ): bool {
        if ($this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        )) {
            return true;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'create' => $this->canCreate($context),
            'update' => $this->canUpdate($context),
            'cancel' => $this->canCancel($context),
            default => false,
        };
    }

    /**
     * Determine whether the user may view the booking.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        if ($this->isOwner($context)) {
            return true;
        }

        return $this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::SUPERVISOR
        ) && $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::BOOKINGS_VIEW
        );
    }

    /**
     * Determine whether the user may create a booking.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::BOOKINGS_CREATE
        );
    }

    /**
     * Determine whether the user may update the booking.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        return $this->isOwner($context);
    }

    /**
     * Determine whether the user may cancel the booking.
     */
    private function canCancel(
        AuthorizationContext $context
    ): bool {
        return $this->isOwner($context);
    }

    /**
     * Determine whether the authenticated user owns the booking.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the authenticated user owns the booking.
     */
    private function isOwner(
        AuthorizationContext $context
    ): bool {
        $ownerId = $context->attribute('owner_id');

        if (
            !is_int($ownerId)
            && !(
                is_string($ownerId)
                && ctype_digit($ownerId)
            )
        ) {
            return false;
        }

        return (int) $ownerId === $context->userId();
    }
}