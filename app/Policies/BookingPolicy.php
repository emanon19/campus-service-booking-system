<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Resource;
use App\Models\ResourceType;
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
     * Determine whether the authenticated user may perform the action.
     *
     * Business eligibility is evaluated after authorization for booking
     * creation. Approval behavior is intentionally handled by Phase 16.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the action is authorized and eligible.
     */
    public function can(
        AuthorizationContext $context
    ): bool {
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
                'view',
                'update',
                'cancel' => true,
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
     * Determine whether the booking may be created for the supplied
     * resource and time slot.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when the resource is bookable and policy limits allow it.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        $resource = $context->attribute('resource');

        if (!$resource instanceof Resource) {
            return false;
        }

        if (
            !$resource->isActive()
            || $resource->getStatus() !== 'available'
        ) {
            return false;
        }

        $resourceType = $context->attribute('resource_type');

        if (!$resourceType instanceof ResourceType) {
            return false;
        }

        if (!$resourceType->isActive()) {
            return false;
        }

        if (
            $resource->getResourceTypeId()
            !== $resourceType->getId()
        ) {
            return false;
        }

        return $this->bookingLimitPolicy->can($context);
    }

    /**
     * Determine whether the user may view the booking.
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
     * Determine whether the user may update the booking.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        return ResourceOwnership::isOwner($context);
    }

    /**
     * Determine whether the user may cancel the booking.
     */
    private function canCancel(
        AuthorizationContext $context
    ): bool {
        return ResourceOwnership::isOwner($context);
    }
}