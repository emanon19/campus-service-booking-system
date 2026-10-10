<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Booking;
use App\Security\PermissionNames;
use App\Security\RoleNames;
use App\Services\AuthorizationService;

final class ApprovalPolicy extends AbstractPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Determine whether the user may view or decide a booking approval.
     *
     * Expected attributes:
     * - supervisor_id: assigned supervisor ID for the approval.
     * - booking: Booking instance when validating a decision.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool Whether the action is authorized.
     */
    public function can(AuthorizationContext $context): bool
    {
        $userId = $context->userId();

        $isAdmin = $this->authorizationService->hasRole(
            $userId,
            RoleNames::ADMIN
        );

        if ($isAdmin) {
            return in_array(
                $context->action(),
                ['view', 'approve', 'reject'],
                true
            );
        }

        if (
            !$this->authorizationService->hasRole(
                $userId,
                RoleNames::SUPERVISOR
            )
        ) {
            return false;
        }

        return match ($context->action()) {
            'view' => $this->canView($context),
            'approve' => $this->canDecide(
                $context,
                PermissionNames::APPROVALS_APPROVE
            ),
            'reject' => $this->canDecide(
                $context,
                PermissionNames::APPROVALS_REJECT
            ),
            default => false,
        };
    }

    /**
     * Determine whether a supervisor may view approval records.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool
     */
    private function canView(AuthorizationContext $context): bool
    {
        return $this->authorizationService->hasPermission(
            $context->userId(),
            PermissionNames::APPROVALS_VIEW
        );
    }

    /**
     * Check decision permission, assignment scope, and booking eligibility.
     *
     * Booking state is checked here as a policy safeguard. The approval
     * service must recheck it while holding the booking row lock.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param string $permission Required permission.
     * @return bool
     */
    private function canDecide(
        AuthorizationContext $context,
        string $permission
    ): bool {
        if (
            !$this->authorizationService->hasPermission(
                $context->userId(),
                $permission
            )
            || !$this->isAssignedSupervisor($context)
        ) {
            return false;
        }

        $booking = $context->attribute('booking');

        if (!$booking instanceof Booking) {
            return false;
        }

        return $booking->getStatus() === 'pending';
    }

    /**
     * Determine whether a user may access the unfiltered approval queue.
     *
     * @param int $userId Authenticated user ID.
     * @return bool
     */
    public function canViewAll(int $userId): bool
    {
        return $userId > 0
            && $this->authorizationService->hasRole(
                $userId,
                RoleNames::ADMIN
            );
    }

    /**
     * Verify that the acting supervisor is assigned to the booking's resource.
     *
     * The service must obtain this assignment from trusted database data,
     * never directly from unvalidated client input.
     *
     * @param AuthorizationContext $context Authorization context.
     * @return bool
     */
    private function isAssignedSupervisor(
        AuthorizationContext $context
    ): bool {
        $supervisorId = $context->attribute('supervisor_id');

        if (
            (!is_int($supervisorId)
                && !(is_string($supervisorId) && ctype_digit($supervisorId)))
            || (int) $supervisorId <= 0
        ) {
            return false;
        }

        return (int) $supervisorId === $context->userId();
    }
}