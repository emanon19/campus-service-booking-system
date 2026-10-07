<?php

declare(strict_types=1);

namespace App\Models;

final class Location
{
    public function __construct(
        private ?int $id,
        private string $name,
        private ?string $building,
        private ?string $floor,
        private ?string $roomNumber,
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

    public function getName(): string
    {
        return $this->name;
    }

    public function getBuilding(): ?string
    {
        return $this->building;
    }

    public function getFloor(): ?string
    {
        return $this->floor;
    }

    public function getRoomNumber(): ?string
    {
        return $this->roomNumber;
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

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setBuilding(?string $building): void
    {
        $this->building = $building;
    }

    public function setFloor(?string $floor): void
    {
        $this->floor = $floor;
    }

    public function setRoomNumber(?string $roomNumber): void
    {
        $this->roomNumber = $roomNumber;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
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
            'name' => $this->name,
            'building' => $this->building,
            'floor' => $this->floor,
            'room_number' => $this->roomNumber,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}