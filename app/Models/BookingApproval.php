<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

final class BookingApproval
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    /** @var list<string> */
    private const STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
    ];

    public function __construct(
        private ?int $id,
        private int $bookingId,
        private int $supervisorId,
        private string $status = self::PENDING,
        private ?string $comment = null,
        private ?string $decidedAt = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
        if ($this->id !== null && $this->id < 1) {
            throw new InvalidArgumentException(
                'Approval ID must be a positive integer.'
            );
        }

        if ($this->bookingId < 1) {
            throw new InvalidArgumentException(
                'Booking ID must be a positive integer.'
            );
        }

        if ($this->supervisorId < 1) {
            throw new InvalidArgumentException(
                'Supervisor ID must be a positive integer.'
            );
        }

        $this->assertValidStatus($this->status);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException(
                'Approval ID must be a positive integer.'
            );
        }

        $this->id = $id;
    }

    public function getBookingId(): int
    {
        return $this->bookingId;
    }

    public function getSupervisorId(): int
    {
        return $this->supervisorId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->assertValidStatus($status);
        $this->status = $status;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getDecidedAt(): ?string
    {
        return $this->decidedAt;
    }

    public function setDecidedAt(?string $decidedAt): void
    {
        $this->decidedAt = $decidedAt;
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
     * Convert the approval into a database/API-friendly array.
     *
     * @return array{
     *     id: int|null,
     *     booking_id: int,
     *     supervisor_id: int,
     *     status: string,
     *     comment: string|null,
     *     decided_at: string|null,
     *     created_at: string|null,
     *     updated_at: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->bookingId,
            'supervisor_id' => $this->supervisorId,
            'status' => $this->status,
            'comment' => $this->comment,
            'decided_at' => $this->decidedAt,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /**
     * Create an approval model from a database/API row.
     *
     * @param array<string, mixed> $data Approval row.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            bookingId: (int) ($data['booking_id'] ?? 0),
            supervisorId: (int) ($data['supervisor_id'] ?? 0),
            status: (string) ($data['status'] ?? self::PENDING),
            comment: isset($data['comment'])
                ? (string) $data['comment']
                : null,
            decidedAt: isset($data['decided_at'])
                ? (string) $data['decided_at']
                : null,
            createdAt: isset($data['created_at'])
                ? (string) $data['created_at']
                : null,
            updatedAt: isset($data['updated_at'])
                ? (string) $data['updated_at']
                : null,
        );
    }

    /**
     * Check whether a status is supported by the approval schema.
     */
    public static function isValidStatus(string $status): bool
    {
        return in_array($status, self::STATUSES, true);
    }

    private function assertValidStatus(string $status): void
    {
        if (!self::isValidStatus($status)) {
            throw new InvalidArgumentException(
                sprintf('Invalid booking approval status "%s".', $status)
            );
        }
    }
}