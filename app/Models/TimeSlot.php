<?php

declare(strict_types=1);

namespace App\Models;

final class TimeSlot
{
    private ?int $id;

    private string $slotDate;

    private string $startTime;

    private string $endTime;

    private bool $isPeak;

    private bool $isActive;

    private string $createdAt;

    /**
     * @param int|null $id
     * @param string $slotDate
     * @param string $startTime
     * @param string $endTime
     * @param bool $isPeak
     * @param bool $isActive
     * @param string $createdAt
     */
    public function __construct(
        ?int $id,
        string $slotDate,
        string $startTime,
        string $endTime,
        bool $isPeak = false,
        bool $isActive = true,
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->slotDate = $slotDate;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->isPeak = $isPeak;
        $this->isActive = $isActive;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlotDate(): string
    {
        return $this->slotDate;
    }

    public function getStartTime(): string
    {
        return $this->startTime;
    }

    public function getEndTime(): string
    {
        return $this->endTime;
    }

    public function isPeak(): bool
    {
        return $this->isPeak;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    /**
     * @param string $slotDate
     */
    public function setSlotDate(string $slotDate): void
    {
        $this->slotDate = $slotDate;
    }

    /**
     * @param string $startTime
     */
    public function setStartTime(string $startTime): void
    {
        $this->startTime = $startTime;
    }

    /**
     * @param string $endTime
     */
    public function setEndTime(string $endTime): void
    {
        $this->endTime = $endTime;
    }

    /**
     * @param bool $isPeak
     */
    public function setPeak(bool $isPeak): void
    {
        $this->isPeak = $isPeak;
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
            'slot_date' => $this->slotDate,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'is_peak' => $this->isPeak,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) ? (int) $data['id'] : null,
            (string) $data['slot_date'],
            (string) $data['start_time'],
            (string) $data['end_time'],
            self::toBool($data['is_peak'] ?? false),
            self::toBool($data['is_active'] ?? true),
            (string) ($data['created_at'] ?? '')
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