<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;

final class AuditLog
{
    /**
     * @param int|null $id
     * @param int|null $userId
     * @param string $action
     * @param string|null $entityType
     * @param int|null $entityId
     * @param array<string, mixed>|null $oldData
     * @param array<string, mixed>|null $newData
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @param DateTimeImmutable|null $createdAt
     */
    public function __construct(
        private readonly ?int $id,
        private readonly ?int $userId,
        private readonly string $action,
        private readonly ?string $entityType,
        private readonly ?int $entityId,
        private readonly ?array $oldData,
        private readonly ?array $newData,
        private readonly ?string $ipAddress,
        private readonly ?string $userAgent,
        private readonly ?DateTimeImmutable $createdAt = null
    ) {
        if (trim($this->action) === '') {
            throw new InvalidArgumentException(
                'Audit action cannot be empty.'
            );
        }

        if ($this->id !== null && $this->id < 1) {
            throw new InvalidArgumentException(
                'Audit log ID must be positive.'
            );
        }

        if ($this->userId !== null && $this->userId < 1) {
            throw new InvalidArgumentException(
                'Audit user ID must be positive or null.'
            );
        }

        if ($this->entityId !== null && $this->entityId < 1) {
            throw new InvalidArgumentException(
                'Audit entity ID must be positive or null.'
            );
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOldData(): ?array
    {
        return $this->oldData;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getNewData(): ?array
    {
        return $this->newData;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Serialize the audit log for application responses.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'action' => $this->action,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'old_data' => $this->oldData,
            'new_data' => $this->newData,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'created_at' => $this->createdAt?->format(
                DateTimeImmutable::ATOM
            ),
        ];
    }

    /**
     * Construct an audit model from a database row.
     *
     * PostgreSQL JSONB values may be returned as JSON strings.
     *
     * @param array<string, mixed> $data Database row.
     */
    public static function fromArray(array $data): self
    {
        $createdAt = $data['created_at'] ?? null;

        if ($createdAt !== null && !is_string($createdAt)) {
            throw new InvalidArgumentException(
                'Audit created_at must be a string or null.'
            );
        }

        return new self(
            id: self::nullablePositiveInt($data['id'] ?? null, 'id'),
            userId: self::nullablePositiveInt($data['user_id'] ?? null, 'user_id'),
            action: self::requiredString($data['action'] ?? null, 'action'),
            entityType: self::nullableString($data['entity_type'] ?? null, 'entity_type'),
            entityId: self::nullablePositiveInt($data['entity_id'] ?? null, 'entity_id'),
            oldData: self::decodeJsonArray($data['old_data'] ?? null, 'old_data'),
            newData: self::decodeJsonArray($data['new_data'] ?? null, 'new_data'),
            ipAddress: self::nullableString($data['ip_address'] ?? null, 'ip_address'),
            userAgent: self::nullableString($data['user_agent'] ?? null, 'user_agent'),
            createdAt: $createdAt !== null
                ? new DateTimeImmutable($createdAt)
                : null
        );
    }

    /**
     * Decode a nullable JSONB value into an associative array.
     *
     * @param mixed $value Database JSONB value.
     * @param string $field Field name for validation errors.
     * @return array<string, mixed>|null
     */
    private static function decodeJsonArray(
        mixed $value,
        string $field
    ): ?array {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            try {
                $value = json_decode(
                    $value,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                throw new InvalidArgumentException(
                    sprintf('Audit field "%s" contains invalid JSON.', $field),
                    0,
                    $exception
                );
            }
        }

        if (!is_array($value)) {
            throw new InvalidArgumentException(
                sprintf('Audit field "%s" must contain a JSON object or null.', $field)
            );
        }

        return $value;
    }

    /**
     * Parse an optional positive integer from a database row.
     *
     * @param mixed $value Database value.
     * @param string $field Field name.
     */
    private static function nullablePositiveInt(
        mixed $value,
        string $field
    ): ?int {
        if ($value === null) {
            return null;
        }

        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value < 1
        ) {
            throw new InvalidArgumentException(
                sprintf('Audit field "%s" must be a positive integer or null.', $field)
            );
        }

        return (int) $value;
    }

    /**
     * Parse a required string from a database row.
     *
     * @param mixed $value Database value.
     * @param string $field Field name.
     */
    private static function requiredString(
        mixed $value,
        string $field
    ): string {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(
                sprintf('Audit field "%s" must be a non-empty string.', $field)
            );
        }

        return $value;
    }

    /**
     * Parse an optional string from a database row.
     *
     * @param mixed $value Database value.
     * @param string $field Field name.
     */
    private static function nullableString(
        mixed $value,
        string $field
    ): ?string {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                sprintf('Audit field "%s" must be a string or null.', $field)
            );
        }

        return $value;
    }
}