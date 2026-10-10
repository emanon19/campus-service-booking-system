<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\NotificationContract;
use App\Support\NotificationType;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use LogicException;

final class Notification
{
    private ?int $id;

    private int $userId;

    private string $type;

    private string $title;

    private string $message;

    private bool $isRead;

    private ?DateTimeImmutable $readAt;

    private ?DateTimeImmutable $createdAt;

    /**
     * @param int|null $id Persisted notification ID.
     * @param int $userId Recipient user ID.
     * @param string $type Notification type.
     * @param string $title Notification title.
     * @param string $message Notification message.
     * @param bool $isRead Whether the recipient has read the notification.
     * @param DateTimeInterface|null $readAt Read timestamp.
     * @param DateTimeInterface|null $createdAt Creation timestamp.
     */
    public function __construct(
        ?int $id,
        int $userId,
        string $type,
        string $title,
        string $message,
        bool $isRead = false,
        ?DateTimeInterface $readAt = null,
        ?DateTimeInterface $createdAt = null
    ) {
        if ($id !== null && $id <= 0) {
            throw new InvalidArgumentException(
                'Notification ID must be positive when provided.'
            );
        }

        if ($userId <= 0) {
            throw new InvalidArgumentException(
                'Notification recipient ID must be positive.'
            );
        }

        if (!NotificationType::isKnown($type)) {
            throw new InvalidArgumentException(
                sprintf('Unknown notification type: %s.', $type)
            );
        }

        if ($title === '' || mb_strlen($title) > 255) {
            throw new InvalidArgumentException(
                'Notification title must contain between 1 and 255 characters.'
            );
        }

        if ($message === '') {
            throw new InvalidArgumentException(
                'Notification message cannot be empty.'
            );
        }

        if ($isRead !== ($readAt !== null)) {
            throw new InvalidArgumentException(
                'Notification read state and read timestamp must be consistent.'
            );
        }

        $this->id = $id;
        $this->userId = $userId;
        $this->type = $type;
        $this->title = $title;
        $this->message = $message;
        $this->isRead = $isRead;
        $this->readAt = $readAt === null
            ? null
            : DateTimeImmutable::createFromInterface($readAt);
        $this->createdAt = $createdAt === null
            ? null
            : DateTimeImmutable::createFromInterface($createdAt);
    }

    /**
     * Hydrate a notification from a database row.
     *
     * @param array<string, mixed> $data Database row.
     */
    public static function fromArray(array $data): self
    {
        foreach (
            [
                'id',
                'user_id',
                'type',
                'title',
                'message',
                'is_read',
                'read_at',
                'created_at',
            ] as $field
        ) {
            if (!array_key_exists($field, $data)) {
                throw new InvalidArgumentException(
                    sprintf('Missing notification field: %s.', $field)
                );
            }
        }

        $isRead = self::parseBoolean($data['is_read']);

        if (!is_numeric($data['id']) || !is_numeric($data['user_id'])) {
            throw new InvalidArgumentException(
                'Notification IDs must be numeric.'
            );
        }

        if (
            !is_string($data['type'])
            || !is_string($data['title'])
            || !is_string($data['message'])
            || !is_string($data['created_at'])
        ) {
            throw new InvalidArgumentException(
                'Notification row contains invalid field types.'
            );
        }

        if (
            $data['read_at'] !== null
            && !is_string($data['read_at'])
            && !$data['read_at'] instanceof DateTimeInterface
        ) {
            throw new InvalidArgumentException(
                'Notification read timestamp is invalid.'
            );
        }

        return new self(
            (int) $data['id'],
            (int) $data['user_id'],
            $data['type'],
            $data['title'],
            $data['message'],
            $isRead,
            self::parseDateTime($data['read_at']),
            self::parseDateTime($data['created_at'])
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function getReadAt(): ?DateTimeImmutable
    {
        return $this->readAt;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Mark the notification as read.
     *
     * Repeated calls preserve the original read timestamp.
     *
     * @param DateTimeInterface|null $readAt Read timestamp.
     */
    public function markAsRead(?DateTimeInterface $readAt = null): void
    {
        if ($this->isRead) {
            return;
        }

        $this->isRead = true;
        $this->readAt = DateTimeImmutable::createFromInterface(
            $readAt ?? new DateTimeImmutable()
        );
    }

    /**
     * Serialize the model for internal application use.
     *
     * @return array<string, int|string|bool|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'is_read' => $this->isRead,
            'read_at' => $this->readAt?->format('Y-m-d\TH:i:s.uP'),
            'created_at' => $this->createdAt?->format('Y-m-d\TH:i:s.uP'),
        ];
    }

    /**
     * Serialize a persisted notification for API responses.
     *
     * @return array{
     *     id: int,
     *     user_id: int,
     *     type: string,
     *     title: string,
     *     message: string,
     *     is_read: bool,
     *     read_at: ?string,
     *     created_at: string
     * }
     */
    public function toApiArray(): array
    {
        if ($this->id === null || $this->createdAt === null) {
            throw new LogicException(
                'Only persisted notifications can be serialized for API responses.'
            );
        }

        return NotificationContract::serialize($this->toArray());
    }

    private static function parseBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1' || $value === 't') {
            return true;
        }

        if ($value === 0 || $value === '0' || $value === 'f') {
            return false;
        }

        if (is_string($value)) {
            $parsed = filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($parsed !== null) {
                return $parsed;
            }
        }

        throw new InvalidArgumentException(
            'Notification read state must be boolean.'
        );
    }

    private static function parseDateTime(
        mixed $value
    ): ?DateTimeImmutable {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(
                'Notification timestamp must be a valid date-time string.'
            );
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception $exception) {
            throw new InvalidArgumentException(
                'Notification timestamp is invalid.',
                previous: $exception
            );
        }
    }
}