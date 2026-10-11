<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\TimeSlot;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class BookingPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService,
        private readonly BookingLimitPolicy $bookingLimitPolicy
    ) {
    }

    /**
     * Determine whether the user may perform the requested action.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether the action is authorized and eligible.
     */
    public function can(AuthorizationContext $context): bool
    {
        $isAdmin = $this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        );

        if ($context->action() === 'create') {
            if (
                !$isAdmin
                && !$this->authorizationService->hasPermission(
                    $context->userId(),
                    PermissionNames::BOOKINGS_CREATE
                )
            ) {
                return false;
            }

            return $this->canCreate($context);
        }

        if ($isAdmin) {
            return match ($context->action()) {
                'view', 'cancel' => true,
                'update' => $this->canUpdateWithinLimit($context),
                default => false,
            };
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'update' => $this->canUpdate($context),
            'cancel' => $this->canCancel($context),
            default => false,
        };
    }

    /**
     * Determine whether a booking can be created.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether creation is allowed.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        $resource = $context->attribute('resource');

        if (
            !$resource instanceof Resource
            || !$resource->isActive()
            || $resource->getStatus() !== 'available'
        ) {
            return false;
        }

        $resourceType = $context->attribute('resource_type');

        if (
            !$resourceType instanceof ResourceType
            || !$resourceType->isActive()
            || $resource->getResourceTypeId() !== $resourceType->getId()
        ) {
            return false;
        }

        return $this->bookingLimitPolicy->can($context);
    }

    /**
     * Determine whether the user may view a booking.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether viewing is allowed.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        if (ResourceOwnership::isOwner($context)) {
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
     * Determine whether the owner may update a booking within policy limits.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether updating is allowed.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        if (!ResourceOwnership::isOwner($context)) {
            return false;
        }

        return $this->canUpdateWithinLimit($context);
    }

    /**
     * Check the target time slot against the booking owner's weekly limit.
     *
     * Administrators may update bookings, but the owner's booking limit
     * still applies.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether the update satisfies the weekly limit.
     */
    private function canUpdateWithinLimit(
        AuthorizationContext $context
    ): bool {
        $ownerId = $context->attribute('owner_id');
        $bookingId = $context->attribute('booking_id');
        $timeSlot = $context->attribute('time_slot');

        if (
            !is_int($ownerId)
            || $ownerId <= 0
            || !is_int($bookingId)
            || $bookingId <= 0
            || !$timeSlot instanceof TimeSlot
        ) {
            return false;
        }

        return $this->bookingLimitPolicy->canUpdate(
            $ownerId,
            $timeSlot,
            $bookingId
        );
    }

    /**
     * Determine whether the owner may cancel a booking.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether cancellation is allowed.
     */
    private function canCancel(
        AuthorizationContext $context
    ): bool {
        return ResourceOwnership::isOwner($context);
    }

    /**
     * Determine whether the user may search across all bookings.
     *
     * @param int $userId Authenticated user ID.
     * @return bool Whether the user has admin-wide booking visibility.
     */
    public function canViewAll(int $userId): bool
    {
        return $userId > 0
            && $this->authorizationService->hasRole(
                $userId,
                RoleNames::ADMIN
            );
    }
}