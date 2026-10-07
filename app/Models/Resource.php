<?php

declare(strict_types=1);

namespace App\Models;

final class Resource
{
    public function __construct(
        private ?int $id,
        private int $resourceTypeId,
        private int $locationId,
        private string $name,
        private string $code,
        private ?string $description,
        private ?int $capacity,
        private string $status,
        private bool $isActive,
        private ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getResourceTypeId(): int
    {
        return $this->resourceTypeId;
    }

    public function getLocationId(): int
    {
        return $this->locationId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function getStatus(): string
    {
        return $this->status;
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

    public function setResourceTypeId(int $resourceTypeId): void
    {
        $this->resourceTypeId = $resourceTypeId;
    }

    public function setLocationId(int $locationId): void
    {
        $this->locationId = $locationId;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setCapacity(?int $capacity): void
    {
        $this->capacity = $capacity;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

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
            'resource_type_id' => $this->resourceTypeId,
            'location_id' => $this->locationId,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'capacity' => $this->capacity,
            'status' => $this->status,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}