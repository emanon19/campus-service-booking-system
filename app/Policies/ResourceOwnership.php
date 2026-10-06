<?php

declare(strict_types=1);

namespace App\Policies;

final class ResourceOwnership
{
    /**
     * Determine whether the authenticated user owns the target resource.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param string $ownerAttribute Attribute containing the owner ID.
     * @return bool True when the authenticated user owns the resource.
     */
    public static function isOwner(
        AuthorizationContext $context,
        string $ownerAttribute = 'owner_id'
    ): bool {
        $ownerId = $context->attribute(
            $ownerAttribute
        );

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

    /**
     * Determine whether the authenticated user is within the
     * target resource scope.
     *
     * @param AuthorizationContext $context Authorization context.
     * @param string $scopeAttribute Attribute containing the scoped user ID.
     * @return bool True when the authenticated user owns the scope.
     */
    public static function isInScope(
        AuthorizationContext $context,
        string $scopeAttribute
    ): bool {
        return self::isOwner(
            $context,
            $scopeAttribute
        );
    }
}