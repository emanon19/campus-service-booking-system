<?php

declare(strict_types=1);

namespace App\Models;

final class Permission
{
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
}