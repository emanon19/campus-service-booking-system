<?php

declare(strict_types=1);

namespace App\Models;

final class Booking
{
    private ?int $id;

    private int $userId;

    private int $resourceId;

    private int $timeSlotId;

    private ?string $purpose;

    private string $status;

    private string $createdAt;

    private string $updatedAt;

    private ?string $cancelledAt;

    /**
     * @param int|null $id
     * @param int $userId
     * @param int $resourceId
     * @param int $timeSlotId
     * @param string|null $purpose
     * @param string $status
     * @param string $createdAt
     * @param string $updatedAt
     * @param string|null $cancelledAt
     */
    public function __construct(
        ?int $id,
        int $userId,
        int $resourceId,
        int $timeSlotId,
        ?string $purpose,
        string $status = 'pending',
        string $createdAt = '',
        string $updatedAt = '',
        ?string $cancelledAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->resourceId = $resourceId;
        $this->timeSlotId = $timeSlotId;
        $this->purpose = $purpose;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->cancelledAt = $cancelledAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getResourceId(): int
    {
        return $this->resourceId;
    }

    public function getTimeSlotId(): int
    {
        return $this->timeSlotId;
    }

    public function getPurpose(): ?string
    {
        return $this->purpose;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function getCancelledAt(): ?string
    {
        return $this->cancelledAt;
    }

    /**
     * @param int $userId
     */
    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    /**
     * @param int $resourceId
     */
    public function setResourceId(int $resourceId): void
    {
        $this->resourceId = $resourceId;
    }

    /**
     * @param int $timeSlotId
     */
    public function setTimeSlotId(int $timeSlotId): void
    {
        $this->timeSlotId = $timeSlotId;
    }

    /**
     * @param string|null $purpose
     */
    public function setPurpose(?string $purpose): void
    {
        $this->purpose = $purpose;
    }

    /**
     * @param string $status
     */
    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    /**
     * @param string|null $cancelledAt
     */
    public function setCancelledAt(?string $cancelledAt): void
    {
        $this->cancelledAt = $cancelledAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'resource_id' => $this->resourceId,
            'time_slot_id' => $this->timeSlotId,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'cancelled_at' => $this->cancelledAt,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) ? (int) $data['id'] : null,
            (int) $data['user_id'],
            (int) $data['resource_id'],
            (int) $data['time_slot_id'],
            isset($data['purpose'])
                ? (string) $data['purpose']
                : null,
            (string) ($data['status'] ?? 'pending'),
            (string) ($data['created_at'] ?? ''),
            (string) ($data['updated_at'] ?? ''),
            isset($data['cancelled_at'])
                ? (string) $data['cancelled_at']
                : null
        );
    }
}