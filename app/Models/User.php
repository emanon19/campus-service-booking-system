<?php

declare(strict_types=1);

namespace App\Models;

class User
{
    public function __construct(
        private int $id,
        private string $username,
        private string $email,
        private string $passwordHash,
        private string $fullName,
        private ?string $phone,
        private bool $isActive,
        private string $createdAt,
        private string $updatedAt
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setFullName(string $fullName): void
    {
        $this->fullName = $fullName;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }
}