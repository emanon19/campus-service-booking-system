<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\Event;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Repositories\AuditLogRepository;
use InvalidArgumentException;

final class AuditObserver implements CriticalObserver
{
    public function __construct(
        private readonly AuditLogRepository $auditLogRepository
    ) {
    }

    public function handle(Event $event): void
    {
        $payload = $event->payload();

        if ($event instanceof UserCreated) {
            $this->auditLogRepository->create([
                'user_id' => $this->positiveId($payload['actor_id'] ?? null),
                'action' => 'user.created',
                'entity_type' => 'user',
                'entity_id' => $this->positiveId($payload['user_id'] ?? null),
                'old_data' => null,
                'new_data' => $this->publicSnapshot($payload['after'] ?? null),
            ]);

            return;
        }

        if ($event instanceof UserUpdated) {
            $this->auditLogRepository->create([
                'user_id' => $this->positiveId($payload['actor_id'] ?? null),
                'action' => 'user.updated',
                'entity_type' => 'user',
                'entity_id' => $this->positiveId($payload['user_id'] ?? null),
                'old_data' => $this->publicSnapshot($payload['before'] ?? null),
                'new_data' => $this->publicSnapshot($payload['after'] ?? null),
            ]);
        }
    }

    private function positiveId(mixed $value): int
    {
        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value <= 0
        ) {
            throw new InvalidArgumentException('Audit event contains an invalid identifier.');
        }

        return (int) $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function publicSnapshot(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('Audit event contains an invalid user snapshot.');
        }

        unset($value['password'], $value['password_hash']);

        return $value;
    }
}