<?php

declare(strict_types=1);

namespace App\Models;

final class Role
{
    public const USER = 'user';

    public const SUPERVISOR = 'supervisor';

    public const ADMIN = 'admin';

    public function __construct(
        private int $id,
        private string $name,
        private ?string $description,
        private string $createdAt
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function isUser(): bool
    {
        return $this->name === self::USER;
    }

    public function isSupervisor(): bool
    {
        return $this->name === self::SUPERVISOR;
    }

    public function isAdmin(): bool
    {
        return $this->name === self::ADMIN;
    }
}