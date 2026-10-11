<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\BookingApproved;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingRejected;
use App\Events\BookingUpdated;
use App\Events\Event;
use App\Events\PolicyActivated;
use App\Events\PolicyCreated;
use App\Events\PolicyDeactivated;
use App\Events\PolicyDeleted;
use App\Events\PolicyUpdated;
use App\Events\ResourceActivated;
use App\Events\ResourceCreated;
use App\Events\ResourceDeactivated;
use App\Events\ResourceDeleted;
use App\Events\ResourceUpdated;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Services\AuditLogService;
use InvalidArgumentException;

final class AuditLogObserver implements CriticalObserver
{
    private const BOOKING_FIELDS = [
        'id',
        'user_id',
        'resource_id',
        'time_slot_id',
        'purpose',
        'status',
        'created_at',
        'updated_at',
        'cancelled_at',
    ];

    private const APPROVAL_FIELDS = [
        'id',
        'booking_id',
        'supervisor_id',
        'status',
        'decision',
        'comment',
        'decided_at',
        'created_at',
        'updated_at',
    ];

    private const RESOURCE_FIELDS = [
        'id',
        'resource_type_id',
        'location_id',
        'name',
        'code',
        'description',
        'capacity',
        'status',
        'is_active',
    ];

    private const USER_FIELDS = [
        'id',
        'username',
        'email',
        'full_name',
        'phone',
        'is_active',
        'created_at',
        'updated_at',
    ];

    private const POLICY_FIELDS = [
        'id',
        'policy_key',
        'policy_value',
        'description',
        'is_active',
        'created_at',
        'updated_at',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function handle(Event $event): void
    {
        $payload = $event->payload();

        match (true) {
            $event instanceof BookingCreated =>
                $this->recordBookingCreated($payload),
            $event instanceof BookingUpdated =>
                $this->recordBookingUpdated($payload),
            $event instanceof BookingCancelled =>
                $this->recordBookingCancelled($payload),
            $event instanceof BookingApproved =>
                $this->recordBookingDecision($payload, 'booking.approved'),
            $event instanceof BookingRejected =>
                $this->recordBookingDecision($payload, 'booking.rejected'),
            $event instanceof ResourceCreated =>
                $this->recordResourceCreated($payload),
            $event instanceof ResourceUpdated =>
                $this->recordResourceChanged($payload, 'resource.updated'),
            $event instanceof ResourceActivated =>
                $this->recordResourceChanged($payload, 'resource.activated'),
            $event instanceof ResourceDeactivated =>
                $this->recordResourceChanged($payload, 'resource.deactivated'),
            $event instanceof ResourceDeleted =>
                $this->recordResourceDeleted($payload),
            $event instanceof UserCreated =>
                $this->recordUserCreated($payload),
            $event instanceof UserUpdated =>
                $this->recordUserUpdated($payload),
            $event instanceof PolicyCreated =>
                $this->recordPolicyCreated($payload),
            $event instanceof PolicyUpdated =>
                $this->recordPolicyChanged($payload, 'policy.updated'),
            $event instanceof PolicyActivated =>
                $this->recordPolicyChanged($payload, 'policy.activated'),
            $event instanceof PolicyDeactivated =>
                $this->recordPolicyChanged($payload, 'policy.deactivated'),
            $event instanceof PolicyDeleted =>
                $this->recordPolicyDeleted($payload),
            default => null,
        };
    }

    /** @param array<string, mixed> $payload */
    private function recordBookingCreated(array $payload): void
    {
        $booking = $this->requireArray($payload, 'booking');
        $id = $this->requireMatchingId($payload, $booking, 'booking_id');

        $this->write(
            $payload,
            'booking.created',
            'booking',
            $id,
            null,
            ['booking' => $this->snapshot($booking, self::BOOKING_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordBookingUpdated(array $payload): void
    {
        $before = $this->requireArray($payload, 'before');
        $after = $this->requireArray($payload, 'after');
        $id = $this->requireMatchingId($payload, $after, 'booking_id');

        if ($this->requireSnapshotId($before) !== $id) {
            throw new InvalidArgumentException(
                'Booking snapshots have mismatched IDs.'
            );
        }

        $this->write(
            $payload,
            'booking.updated',
            'booking',
            $id,
            ['booking' => $this->snapshot($before, self::BOOKING_FIELDS)],
            ['booking' => $this->snapshot($after, self::BOOKING_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordBookingCancelled(array $payload): void
    {
        $booking = $this->requireArray($payload, 'booking');
        $id = $this->requireMatchingId($payload, $booking, 'booking_id');

        $this->write(
            $payload,
            'booking.cancelled',
            'booking',
            $id,
            null,
            ['booking' => $this->snapshot($booking, self::BOOKING_FIELDS)]
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function recordBookingDecision(
        array $payload,
        string $action
    ): void {
        $booking = $this->requireArray($payload, 'booking');
        $approval = $this->requireArray($payload, 'approval');
        $id = $this->requireMatchingId($payload, $booking, 'booking_id');

        $this->write(
            $payload,
            $action,
            'booking',
            $id,
            null,
            [
                'booking' => $this->snapshot($booking, self::BOOKING_FIELDS),
                'approval' => $this->snapshot($approval, self::APPROVAL_FIELDS),
                'decided_by' => $this->requireActor($payload, 'decided_by'),
            ],
            'decided_by'
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordResourceCreated(array $payload): void
    {
        $resource = $this->requireArray($payload, 'resource');
        $id = $this->requireMatchingId($payload, $resource, 'resource_id');

        $this->write(
            $payload,
            'resource.created',
            'resource',
            $id,
            null,
            ['resource' => $this->snapshot($resource, self::RESOURCE_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordResourceChanged(
        array $payload,
        string $action
    ): void {
        $before = $this->requireArray($payload, 'before');
        $after = $this->requireArray($payload, 'after');
        $id = $this->requireMatchingId($payload, $after, 'resource_id');

        if ($this->requireSnapshotId($before) !== $id) {
            throw new InvalidArgumentException(
                'Resource snapshots have mismatched IDs.'
            );
        }

        $this->write(
            $payload,
            $action,
            'resource',
            $id,
            ['resource' => $this->snapshot($before, self::RESOURCE_FIELDS)],
            ['resource' => $this->snapshot($after, self::RESOURCE_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordResourceDeleted(array $payload): void
    {
        $resource = $this->requireArray($payload, 'resource');
        $id = $this->requireMatchingId($payload, $resource, 'resource_id');

        $this->write(
            $payload,
            'resource.deleted',
            'resource',
            $id,
            ['resource' => $this->snapshot($resource, self::RESOURCE_FIELDS)],
            null
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordUserCreated(array $payload): void
    {
        $after = $this->requireArray($payload, 'after');
        $id = $this->requireMatchingId($payload, $after, 'user_id');

        $this->write(
            $payload,
            'user.created',
            'user',
            $id,
            null,
            ['user' => $this->snapshot($after, self::USER_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordUserUpdated(array $payload): void
    {
        $before = $this->requireArray($payload, 'before');
        $after = $this->requireArray($payload, 'after');
        $id = $this->requireMatchingId($payload, $after, 'user_id');

        if ($this->requireSnapshotId($before) !== $id) {
            throw new InvalidArgumentException(
                'User snapshots have mismatched IDs.'
            );
        }

        $this->write(
            $payload,
            'user.updated',
            'user',
            $id,
            ['user' => $this->snapshot($before, self::USER_FIELDS)],
            ['user' => $this->snapshot($after, self::USER_FIELDS)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordPolicyCreated(array $payload): void
    {
        $policy = $this->requireArray($payload, 'policy');
        $id = $this->requireMatchingId($payload, $policy, 'policy_id');

        $this->write(
            $payload,
            'policy.created',
            'policy',
            $id,
            null,
            ['policy' => $this->policySnapshot($policy)]
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @param string $action Audit action.
     */
    private function recordPolicyChanged(
        array $payload,
        string $action
    ): void {
        $before = $this->requireArray($payload, 'before');
        $after = $this->requireArray($payload, 'after');
        $id = $this->requireMatchingId($payload, $after, 'policy_id');

        if ($this->requireSnapshotId($before) !== $id) {
            throw new InvalidArgumentException(
                'Policy snapshots have mismatched IDs.'
            );
        }

        $this->write(
            $payload,
            $action,
            'policy',
            $id,
            ['policy' => $this->policySnapshot($before)],
            ['policy' => $this->policySnapshot($after)]
        );
    }

    /** @param array<string, mixed> $payload */
    private function recordPolicyDeleted(array $payload): void
    {
        $policy = $this->requireArray($payload, 'policy');
        $id = $this->requireMatchingId($payload, $policy, 'policy_id');

        $this->write(
            $payload,
            'policy.deleted',
            'policy',
            $id,
            ['policy' => $this->policySnapshot($policy)],
            null
        );
    }

    /**
     * Create an allowlisted policy snapshot and redact sensitive values.
     *
     * @param array<string, mixed> $data Policy data.
     * @return array<string, mixed>
     */
    private function policySnapshot(array $data): array
    {
        $snapshot = $this->snapshot($data, self::POLICY_FIELDS);
        $policyKey = strtolower((string) ($snapshot['policy_key'] ?? ''));
        $policyValue = $snapshot['policy_value'] ?? null;

        $sensitiveKey = preg_match(
            '/password|passwd|secret|token|credential|authorization|cookie|sessionid|csrf|hash/i',
            $policyKey
        ) === 1;

        $recognizableHash = is_string($policyValue) && (
            preg_match(
                '/^\$(?:2[aby]|argon2(?:i|id))\$/',
                $policyValue
            ) === 1
            || preg_match(
                '/^[a-f0-9]{32,128}$/i',
                trim($policyValue)
            ) === 1
        );

        if ($sensitiveKey || $recognizableHash) {
            $snapshot['policy_value'] = '[REDACTED]';
        }

        return $snapshot;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed>|null $oldData
     * @param array<string, mixed>|null $newData
     */
    private function write(
        array $payload,
        string $action,
        string $entityType,
        int $entityId,
        ?array $oldData,
        ?array $newData,
        string $actorField = 'actor_id'
    ): void {
        $this->auditLogService->record([
            'user_id' => $this->requireActor($payload, $actorField),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_data' => $oldData,
            'new_data' => $newData,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function requireArray(array $payload, string $field): array
    {
        $value = $payload[$field] ?? null;

        if (!is_array($value)) {
            throw new InvalidArgumentException(
                sprintf('Event field "%s" must be an array.', $field)
            );
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $snapshot
     */
    private function requireMatchingId(
        array $payload,
        array $snapshot,
        string $payloadField
    ): int {
        $id = $this->requirePositiveId(
            $payload[$payloadField] ?? null,
            $payloadField
        );

        if ($this->requireSnapshotId($snapshot) !== $id) {
            throw new InvalidArgumentException(
                'Event and snapshot IDs do not match.'
            );
        }

        return $id;
    }

    /** @param array<string, mixed> $snapshot */
    private function requireSnapshotId(array $snapshot): int
    {
        return $this->requirePositiveId(
            $snapshot['id'] ?? null,
            'Snapshot ID'
        );
    }

    /** @param array<string, mixed> $payload */
    private function requireActor(array $payload, string $field): int
    {
        return $this->requirePositiveId(
            $payload[$field] ?? null,
            'Actor ID'
        );
    }

    private function requirePositiveId(mixed $value, string $label): int
    {
        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value < 1
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $label)
            );
        }

        return (int) $value;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $allowed
     * @return array<string, mixed>
     */
    private function snapshot(array $data, array $allowed): array
    {
        return array_intersect_key($data, array_flip($allowed));
    }
}