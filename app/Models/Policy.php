<?php

declare(strict_types=1);

namespace App\Models;

final class Policy
{
    public function __construct(
        private ?int $id,
        private string $policyKey,
        private string $policyValue,
        private ?string $description,
        private bool $isActive,
        private ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPolicyKey(): string
    {
        return $this->policyKey;
    }

    public function getPolicyValue(): string
    {
        return $this->policyValue;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    /**
     * @param string $policyKey
     */
    public function setPolicyKey(string $policyKey): void
    {
        $this->policyKey = $policyKey;
    }

    /**
     * @param string $policyValue
     */
    public function setPolicyValue(string $policyValue): void
    {
        $this->policyValue = $policyValue;
    }

    /**
     * @param string|null $description
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    /**
     * @param bool $isActive
     */
    public function setActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'policy_key' => $this->policyKey,
            'policy_value' => $this->policyValue,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) ? (int) $data['id'] : null,
            (string) $data['policy_key'],
            (string) $data['policy_value'],
            isset($data['description']) ? (string) $data['description'] : null,
            self::toBool($data['is_active'] ?? true),
            isset($data['created_at']) ? (string) $data['created_at'] : null,
            isset($data['updated_at']) ? (string) $data['updated_at'] : null
        );
    }

    /**
     * @param mixed $value
     */
    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}