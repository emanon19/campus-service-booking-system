<?php

declare(strict_types=1);

namespace App\Policies;

use InvalidArgumentException;

final class AuthorizationContext
{
    /**
     * @param int $userId Authenticated user ID.
     * @param string $action Authorization action.
     * @param string|null $resourceType Resource type being accessed.
     * @param int|string|null $resourceId Resource identifier.
     * @param mixed $resource Resource instance or data.
     * @param array<string, mixed> $attributes Additional authorization attributes.
     */
    public function __construct(
        private readonly int $userId,
        private readonly string $action,
        private readonly ?string $resourceType = null,
        private readonly int|string|null $resourceId = null,
        private readonly mixed $resource = null,
        private readonly array $attributes = []
    ) {
        if ($this->userId <= 0) {
            throw new InvalidArgumentException(
                'User ID must be greater than zero.'
            );
        }

        if ($this->action === '') {
            throw new InvalidArgumentException(
                'Authorization action cannot be empty.'
            );
        }

        if (
            $this->resourceType !== null
            && $this->resourceType === ''
        ) {
            throw new InvalidArgumentException(
                'Resource type cannot be empty.'
            );
        }
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function resourceType(): ?string
    {
        return $this->resourceType;
    }

    public function resourceId(): int|string|null
    {
        return $this->resourceId;
    }

    public function resource(): mixed
    {
        return $this->resource;
    }

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }

    public function attribute(
        string $name,
        mixed $default = null
    ): mixed {
        return $this->attributes[$name] ?? $default;
    }

    /**
     * Create an authorization context from an array.
     *
     * @param array<string, mixed> $context
     */
    public static function fromArray(
        array $context
    ): self {
        $userId = $context['user_id'] ?? null;
        $action = $context['action'] ?? null;

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new InvalidArgumentException(
                'Authorization context requires a valid user_id.'
            );
        }

        if (!is_string($action)) {
            throw new InvalidArgumentException(
                'Authorization context requires a valid action.'
            );
        }

        $attributes = $context['attributes'] ?? [];

        if (!is_array($attributes)) {
            throw new InvalidArgumentException(
                'Authorization context attributes must be an array.'
            );
        }

        return new self(
            (int) $userId,
            $action,
            isset($context['resource_type'])
                ? (string) $context['resource_type']
                : null,
            $context['resource_id'] ?? null,
            $context['resource'] ?? null,
            $attributes
        );
    }
}