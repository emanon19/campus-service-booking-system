<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TimeSlot;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class TimeSlotPolicy extends AbstractPolicy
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
        if (!$this->authorizationService->hasRole(
            $context->userId(),
            RoleNames::ADMIN
        )) {
            return false;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'create' => $this->canCreate($context),
            'update' => $this->canUpdate($context),
            'delete' => $this->canDelete($context),
            'activate' => $this->canChangeActiveStatus($context),
            'deactivate' => $this->canChangeActiveStatus($context),
            default => false,
        };
    }

    /**
     * Determine whether the administrator may view time slots.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when authorized.
     */
    private function canView(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::TIME_SLOTS_VIEW
        );
    }

    /**
     * Determine whether the administrator may create a time slot.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when authorized.
     */
    private function canCreate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::TIME_SLOTS_CREATE
        );
    }

    /**
     * Determine whether the administrator may update a time slot.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when authorized.
     */
    private function canUpdate(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::TIME_SLOTS_UPDATE
        );
    }

    /**
     * Determine whether the administrator may delete a time slot.
     *
     * Referenced and system-required time slots are protected from deletion.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when deletion is authorized.
     */
    private function canDelete(
        AuthorizationContext $context
    ): bool {
        if (!$this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::TIME_SLOTS_DELETE
        )) {
            return false;
        }

        if ($this->hasBookingReference($context)) {
            return false;
        }

        return !$this->isSystemRequired($context);
    }

    /**
     * Determine whether the administrator may change active status.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when authorized.
     */
    private function canChangeActiveStatus(
        AuthorizationContext $context
    ): bool {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::TIME_SLOTS_UPDATE
        );
    }

    /**
     * Determine whether the time slot is referenced by a booking.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when referenced.
     */
    private function hasBookingReference(
        AuthorizationContext $context
    ): bool {
        $resource = $context->resource();

        if ($resource instanceof TimeSlot) {
            return $resource->getId() !== null
                && $context->attribute(
                    'has_booking_reference',
                    false
                ) === true;
        }

        return $context->attribute(
            'has_booking_reference',
            false
        ) === true;
    }

    /**
     * Determine whether the time slot is required by the system.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool True when system-required.
     */
    private function isSystemRequired(
        AuthorizationContext $context
    ): bool {
        return $context->attribute(
            'is_system_required',
            false
        ) === true;
    }
}