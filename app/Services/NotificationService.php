<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Models\Notification;
use App\Policies\NotificationPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\NotificationRepository;
use App\Support\NotificationType;
use App\Support\Pagination;
use App\Validators\NotificationValidator;
use InvalidArgumentException;

final class NotificationService implements ServiceInterface
{
    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    public function __construct(
        private readonly NotificationRepository $notificationRepository,
        private readonly NotificationValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly NotificationPolicy $notificationPolicy
    ) {
    }

    /**
     * Execute a notification use case.
     *
     * @param array<string, mixed> $input Service input.
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || trim($action) === '') {
            throw new InvalidArgumentException(
                'Notification service action is required.'
            );
        }

        return match (strtolower(trim($action))) {
            'create' => $this->createNotification($input),
            'get' => $this->getNotification($input),
            'list' => $this->listNotifications($input),
            'count_unread' => $this->countUnreadNotifications($input),
            'mark_read' => $this->markNotificationAsRead($input),
            'mark_all_read' => $this->markAllNotificationsAsRead($input),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported notification service action: %s',
                    $action
                )
            ),
        };
    }

    /**
     * Create a notification for a recipient.
     *
     * This operation is intended for trusted application workflows,
     * such as booking event observers. Do not expose it directly to
     * untrusted clients without a separate creation authorization rule.
     *
     * @param array<string, mixed> $input Notification creation input.
     */
    public function createNotification(array $input): Result
    {
        $data = [
            'user_id' => $input['user_id'] ?? null,
            'type' => $input['type'] ?? null,
            'title' => $input['title'] ?? null,
            'message' => $input['message'] ?? null,
        ];

        $this->validator->validateCreate($data);

        $notification = new Notification(
            id: null,
            userId: (int) $data['user_id'],
            type: trim((string) $data['type']),
            title: trim((string) $data['title']),
            message: trim((string) $data['message']),
            isRead: false,
            readAt: null
        );

        $created = $this->notificationRepository->create(
            $notification
        );

        return Result::success(
            $created->toApiArray(),
            'Notification created successfully.'
        );
    }

    /**
     * Retrieve a notification belonging to the requesting user.
     *
     * @param array<string, mixed> $input Notification lookup input.
     */
    public function getNotification(array $input): Result
    {
        $userId = $this->requireUserId($input['user_id'] ?? null);
        $notificationId = $this->requirePositiveId(
            $input['notification_id'] ?? null,
            'Notification ID'
        );

        $this->authorize(
            $userId,
            'view',
            $userId,
            $notificationId
        );

        $notification = $this->notificationRepository->findByIdForUser(
            $notificationId,
            $userId
        );

        if ($notification === null) {
            return Result::failure(
                'Notification not found.',
                'NOTIFICATION_NOT_FOUND'
            );
        }

        return Result::success(
            $notification->toApiArray(),
            'Notification retrieved successfully.'
        );
    }

    /**
     * List notifications belonging to the requesting user.
     *
     * @param array<string, mixed> $input Listing and pagination input.
     */
    public function listNotifications(array $input): Result
    {
        $userId = $this->requireUserId($input['user_id'] ?? null);

        $this->authorize(
            $userId,
            'list',
            $userId
        );

        $page = $this->requirePositiveInteger(
            $input['page'] ?? 1,
            'Page'
        );

        $perPage = $this->requirePositiveInteger(
            $input['per_page'] ?? self::DEFAULT_PER_PAGE,
            'Items per page'
        );

        if ($perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException(
                sprintf(
                    'Items per page cannot exceed %d.',
                    self::MAX_PER_PAGE
                )
            );
        }

        $total = $this->notificationRepository->countByUserId($userId);
        $pagination = new Pagination($page, $perPage, $total);

        $notifications = $this->notificationRepository->findByUserId(
            $userId,
            $pagination
        );

        return Result::success(
            [
                'items' => array_map(
                    static fn (Notification $notification): array =>
                        $notification->toApiArray(),
                    $notifications
                ),
                'pagination' => $pagination->toArray(),
            ],
            'Notifications retrieved successfully.'
        );
    }

    /**
     * Count unread notifications belonging to the requesting user.
     *
     * @param array<string, mixed> $input Recipient input.
     */
    public function countUnreadNotifications(array $input): Result
    {
        $userId = $this->requireUserId($input['user_id'] ?? null);

        $this->authorize(
            $userId,
            'count_unread',
            $userId
        );

        $count = $this->notificationRepository->countUnreadByUserId(
            $userId
        );

        return Result::success(
            ['unread_count' => $count],
            'Unread notifications counted successfully.'
        );
    }

    /**
     * Mark one notification belonging to the requesting user as read.
     *
     * @param array<string, mixed> $input Notification read input.
     */
    public function markNotificationAsRead(array $input): Result
    {
        $data = [
            'notification_id' => $input['notification_id'] ?? null,
        ];

        $this->validator->validateMarkAsRead($data);

        $userId = $this->requireUserId($input['user_id'] ?? null);
        $notificationId = (int) $data['notification_id'];

        $this->authorize(
            $userId,
            'mark_read',
            $userId,
            $notificationId
        );

        $notification = $this->notificationRepository->findByIdForUser(
            $notificationId,
            $userId
        );

        if ($notification === null) {
            return Result::failure(
                'Notification not found.',
                'NOTIFICATION_NOT_FOUND'
            );
        }

        if ($notification->isRead()) {
            return Result::failure(
                'Notification has already been read.',
                'NOTIFICATION_ALREADY_READ'
            );
        }

        if (!$this->notificationRepository->markAsRead(
            $notificationId,
            $userId
        )) {
            return Result::failure(
                'Notification could not be marked as read.',
                'NOTIFICATION_MARK_READ_FAILED'
            );
        }

        $updated = $this->notificationRepository->findByIdForUser(
            $notificationId,
            $userId
        );

        if ($updated === null) {
            return Result::failure(
                'Updated notification could not be retrieved.',
                'NOTIFICATION_NOT_FOUND'
            );
        }

        return Result::success(
            $updated->toApiArray(),
            'Notification marked as read.'
        );
    }

    /**
     * Mark all unread notifications belonging to the requesting user as read.
     *
     * @param array<string, mixed> $input Recipient input.
     */
    public function markAllNotificationsAsRead(array $input): Result
    {
        $userId = $this->requireUserId($input['user_id'] ?? null);

        $this->authorize(
            $userId,
            'mark_all_read',
            $userId
        );

        $updatedCount = $this->notificationRepository->markAllAsRead(
            $userId
        );

        return Result::success(
            ['updated_count' => $updatedCount],
            'Unread notifications marked as read.'
        );
    }

    /**
     * Enforce notification access policy.
     *
     * @param int $userId Authenticated user ID.
     * @param string $action Notification policy action.
     * @param int $recipientId Notification recipient ID.
     * @param int|null $notificationId Notification ID, when applicable.
     */
    private function authorize(
        int $userId,
        string $action,
        int $recipientId,
        ?int $notificationId = null
    ): void {
        $attributes = [
            'recipient_id' => $recipientId,
        ];

        if ($notificationId !== null) {
            $attributes['notification_id'] = $notificationId;
        }

        $this->policyEngine->enforce(
            $this->notificationPolicy,
            [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => 'notification',
                'resource_id' => $notificationId,
                'attributes' => $attributes,
            ]
        );
    }

    /**
     * Require a valid positive user ID.
     *
     * @param mixed $value User ID input.
     */
    private function requireUserId(mixed $value): int
    {
        return $this->requirePositiveId($value, 'User ID');
    }

    /**
     * Require a positive integer identifier.
     *
     * @param mixed $value Identifier input.
     * @param string $label Identifier label.
     */
    private function requirePositiveId(
        mixed $value,
        string $label
    ): int {
        return $this->requirePositiveInteger($value, $label);
    }

    /**
     * Validate a positive integer input.
     *
     * @param mixed $value Input value.
     * @param string $label Input label.
     */
    private function requirePositiveInteger(
        mixed $value,
        string $label
    ): int {
        if (
            !is_int($value)
            && !(is_string($value) && ctype_digit($value))
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $label)
            );
        }

        $number = (int) $value;

        if ($number <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $label)
            );
        }

        return $number;
    }
}