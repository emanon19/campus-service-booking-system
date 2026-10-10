<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Notification;
use App\Support\Pagination;
use DateTimeInterface;
use InvalidArgumentException;
use RuntimeException;

final class NotificationRepository extends BaseRepository
{
    protected string $table = 'notifications';

    /**
     * Create a notification.
     *
     * @param Notification $notification Notification to persist.
     * @return Notification Persisted notification.
     */
    public function create(Notification $notification): Notification
    {
        if ($notification->getId() !== null) {
            throw new InvalidArgumentException(
                'Cannot create a notification that already has an ID.'
            );
        }

        $id = $this->insertRecord([
            'user_id' => $notification->getUserId(),
            'type' => $notification->getType(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'is_read' => $notification->isRead(),
            'read_at' => $notification->getReadAt()?->format('Y-m-d H:i:sP'),
        ]);

        $created = $this->findById((int) $id);

        if ($created === null) {
            throw new RuntimeException(
                'Created notification could not be retrieved.'
            );
        }

        return $created;
    }

    /**
     * Find a notification by its primary key.
     *
     * @param int $id Notification identifier.
     * @return Notification|null
     */
    public function findById(int $id): ?Notification
    {
        $this->assertPositiveId($id, 'Notification ID');

        $row = $this->fetchOne(
            'SELECT
                id,
                user_id,
                type,
                title,
                message,
                is_read,
                read_at,
                created_at
             FROM notifications
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );

        return $row !== null
            ? Notification::fromArray($row)
            : null;
    }

    /**
     * Find a notification only when it belongs to the specified user.
     *
     * @param int $id Notification identifier.
     * @param int $userId Recipient identifier.
     * @return Notification|null
     */
    public function findByIdForUser(
        int $id,
        int $userId
    ): ?Notification {
        $this->assertPositiveId($id, 'Notification ID');
        $this->assertPositiveId($userId, 'User ID');

        $row = $this->fetchOne(
            'SELECT
                id,
                user_id,
                type,
                title,
                message,
                is_read,
                read_at,
                created_at
             FROM notifications
             WHERE id = :id
               AND user_id = :user_id
             LIMIT 1',
            [
                'id' => $id,
                'user_id' => $userId,
            ]
        );

        return $row !== null
            ? Notification::fromArray($row)
            : null;
    }

    /**
     * List a user's notifications, newest first.
     *
     * Pagination total is intentionally not used to determine the SQL limit.
     *
     * @param int $userId Recipient identifier.
     * @param Pagination $pagination Pagination settings.
     * @return array<int, Notification>
     */
    public function findByUserId(
        int $userId,
        Pagination $pagination
    ): array {
        $this->assertPositiveId($userId, 'User ID');

        $rows = $this->fetchAll(
            'SELECT
                id,
                user_id,
                type,
                title,
                message,
                is_read,
                read_at,
                created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT :limit
             OFFSET :offset',
            [
                'user_id' => $userId,
                'limit' => $pagination->perPage(),
                'offset' => $pagination->offset(),
            ]
        );

        return array_map(
            static fn (array $row): Notification =>
                Notification::fromArray($row),
            $rows
        );
    }

    /**
     * Count all notifications belonging to a user.
     *
     * @param int $userId Recipient identifier.
     * @return int
     */
    public function countByUserId(int $userId): int
    {
        $this->assertPositiveId($userId, 'User ID');

        return (int) $this->fetchColumn(
            'SELECT COUNT(*)
             FROM notifications
             WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
    }

    /**
     * Count unread notifications belonging to a user.
     *
     * @param int $userId Recipient identifier.
     * @return int
     */
    public function countUnreadByUserId(int $userId): int
    {
        $this->assertPositiveId($userId, 'User ID');

        return (int) $this->fetchColumn(
            'SELECT COUNT(*)
             FROM notifications
             WHERE user_id = :user_id
               AND is_read = FALSE',
            ['user_id' => $userId]
        );
    }

    /**
     * Mark one of a user's unread notifications as read.
     *
     * Returns false if the notification does not belong to the user,
     * does not exist, or has already been read.
     *
     * @param int $id Notification identifier.
     * @param int $userId Recipient identifier.
     * @param DateTimeInterface|null $readAt Read timestamp; defaults to now.
     * @return bool Whether a notification was changed.
     */
    public function markAsRead(
        int $id,
        int $userId,
        ?DateTimeInterface $readAt = null
    ): bool {
        $this->assertPositiveId($id, 'Notification ID');
        $this->assertPositiveId($userId, 'User ID');

        $timestamp = $readAt !== null
            ? \DateTimeImmutable::createFromInterface($readAt)
                ->format('Y-m-d H:i:sP')
            : (new \DateTimeImmutable())->format('Y-m-d H:i:sP');

        return $this->execute(
            'UPDATE notifications
             SET is_read = TRUE,
                 read_at = :read_at
             WHERE id = :id
               AND user_id = :user_id
               AND is_read = FALSE',
            [
                'read_at' => $timestamp,
                'id' => $id,
                'user_id' => $userId,
            ]
        )->rowCount() > 0;
    }

    /**
     * Mark all unread notifications belonging to a user as read.
     *
     * @param int $userId Recipient identifier.
     * @param DateTimeInterface|null $readAt Read timestamp; defaults to now.
     * @return int Number of notifications changed.
     */
    public function markAllAsRead(
        int $userId,
        ?DateTimeInterface $readAt = null
    ): int {
        $this->assertPositiveId($userId, 'User ID');

        $timestamp = $readAt !== null
            ? \DateTimeImmutable::createFromInterface($readAt)
                ->format('Y-m-d H:i:sP')
            : (new \DateTimeImmutable())->format('Y-m-d H:i:sP');

        return $this->execute(
            'UPDATE notifications
             SET is_read = TRUE,
                 read_at = :read_at
             WHERE user_id = :user_id
               AND is_read = FALSE',
            [
                'read_at' => $timestamp,
                'user_id' => $userId,
            ]
        )->rowCount();
    }

    /**
     * Validate a positive database identifier.
     *
     * @param int $id Identifier to validate.
     * @param string $name Identifier label for the exception.
     */
    private function assertPositiveId(
        int $id,
        string $name
    ): void {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be greater than zero.', $name)
            );
        }
    }

    /**
     * Check whether the same notification content already exists for a recipient.
     *
     * @param int $userId Recipient identifier.
     * @param string $type Notification type.
     * @param string $title Notification title.
     * @param string $message Notification message.
     */
    public function existsForRecipientAndContent(
        int $userId,
        string $type,
        string $title,
        string $message
    ): bool {
        $this->assertPositiveId($userId, 'User ID');

        return $this->fetchColumn(
            'SELECT 1
            FROM notifications
            WHERE user_id = :user_id
            AND type = :type
            AND title = :title
            AND message = :message
            LIMIT 1',
            [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]
        ) !== false;
    }


}