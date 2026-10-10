<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Repositories\AuditLogRepository;
use InvalidArgumentException;

final class AuditLogService implements ServiceInterface
{
    private const MAX_ACTION_LENGTH = 100;
    private const MAX_ENTITY_TYPE_LENGTH = 100;
    private const MAX_USER_AGENT_LENGTH = 2000;

    private const ALLOWED_FIELDS = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'old_data',
        'new_data',
        'ip_address',
        'user_agent',
    ];

    public function __construct(
        private readonly AuditLogRepository $auditLogRepository
    ) {
    }

    
    /**
     * Execute an audit service operation.
     *
     * Use operation="record" for trusted internal application workflows.
     * Use operation="list" for authorized audit-log queries.
     * Do not expose the record operation directly to untrusted clients.
     *
     * @param array<string, mixed> $input Service input.
     */
    public function execute(array $input = []): Result
    {
        $operation = $input['operation'] ?? null;

        if (!is_string($operation) || trim($operation) === '') {
            throw new InvalidArgumentException(
                'Audit service operation is required.'
            );
        }

        return match (strtolower(trim($operation))) {
            'record' => $this->record(
                array_diff_key($input, ['operation' => true])
            ),
            'list' => $this->listLogs(
                array_diff_key($input, ['operation' => true])
            ),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported audit service operation: %s',
                    $operation
                )
            ),
        };
    }

    /**
     * Record an audit entry from a trusted application workflow.
     *
     * Actor identity must come from the authenticated application context,
     * not from untrusted request data.
     *
     * @param array<string, mixed> $data Audit entry input.
     */
    public function record(array $data): Result
    {
        $this->validateInput($data);

        $record = [
            'user_id' => $data['user_id'] ?? null,
            'action' => trim($data['action']),
            'entity_type' => $this->normalizeOptionalString(
                $data['entity_type'] ?? null,
                'Entity type',
                self::MAX_ENTITY_TYPE_LENGTH
            ),
            'entity_id' => $data['entity_id'] ?? null,
            'old_data' => $this->sanitizeSnapshot(
                $data['old_data'] ?? null
            ),
            'new_data' => $this->sanitizeSnapshot(
                $data['new_data'] ?? null
            ),
            'ip_address' => $this->normalizeIpAddress(
                $data['ip_address'] ?? null
            ),
            'user_agent' => $this->normalizeOptionalString(
                $data['user_agent'] ?? null,
                'User agent',
                self::MAX_USER_AGENT_LENGTH
            ),
        ];

        $id = $this->auditLogRepository->create($record);

        return Result::success(
            ['id' => $id],
            'Audit log recorded successfully.'
        );
    }

    /**
     * Validate the audit entry and reject unexpected fields.
     *
     * @param array<string, mixed> $data Audit entry input.
     */
    private function validateInput(array $data): void
    {
        foreach ($data as $key => $value) {
            if (!in_array($key, self::ALLOWED_FIELDS, true)) {
                throw new InvalidArgumentException(
                    sprintf('Unsupported audit field: %s', (string) $key)
                );
            }
        }

        $action = $data['action'] ?? null;

        if (
            !is_string($action)
            || trim($action) === ''
            || strlen(trim($action)) > self::MAX_ACTION_LENGTH
        ) {
            throw new InvalidArgumentException(
                'Audit action must be a non-empty string of at most 100 characters.'
            );
        }

        if (!preg_match('/^[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*$/', trim($action))) {
            throw new InvalidArgumentException(
                'Audit action must use a stable lowercase action name.'
            );
        }

        $this->validateOptionalPositiveId(
            $data['user_id'] ?? null,
            'User ID'
        );

        $this->validateOptionalPositiveId(
            $data['entity_id'] ?? null,
            'Entity ID'
        );

        foreach (['old_data', 'new_data'] as $field) {
            if (
                array_key_exists($field, $data)
                && $data[$field] !== null
                && !is_array($data[$field])
            ) {
                throw new InvalidArgumentException(
                    sprintf('Audit field "%s" must be an array or null.', $field)
                );
            }
        }

        if (
            array_key_exists('entity_type', $data)
            && $data['entity_type'] !== null
        ) {
            $this->normalizeOptionalString(
                $data['entity_type'],
                'Entity type',
                self::MAX_ENTITY_TYPE_LENGTH
            );
        }

        if (
            array_key_exists('user_agent', $data)
            && $data['user_agent'] !== null
        ) {
            $this->normalizeOptionalString(
                $data['user_agent'],
                'User agent',
                self::MAX_USER_AGENT_LENGTH
            );
        }

        if (
            array_key_exists('ip_address', $data)
            && $data['ip_address'] !== null
        ) {
            $this->normalizeIpAddress($data['ip_address']);
        }
    }

    /**
     * Validate an optional positive identifier.
     *
     * @param mixed $value Identifier value.
     * @param string $label Identifier label.
     */
    private function validateOptionalPositiveId(
        mixed $value,
        string $label
    ): void {
        if ($value === null) {
            return;
        }

        if (!is_int($value) || $value < 1) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer or null.', $label)
            );
        }
    }

    /**
     * Normalize an optional string field.
     *
     * @param mixed $value Field value.
     * @param string $label Field label.
     * @param int $maxLength Maximum allowed length.
     */
    private function normalizeOptionalString(
        mixed $value,
        string $label,
        int $maxLength
    ): ?string {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                sprintf('%s must be a string or null.', $label)
            );
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (strlen($value) > $maxLength) {
            throw new InvalidArgumentException(
                sprintf('%s cannot exceed %d characters.', $label, $maxLength)
            );
        }

        return $value;
    }

    /**
     * Validate and normalize an IP address.
     *
     * @param mixed $value IP address value.
     */
    private function normalizeIpAddress(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_string($value)
            || filter_var($value, FILTER_VALIDATE_IP) === false
        ) {
            throw new InvalidArgumentException(
                'IP address must be a valid IPv4 or IPv6 address.'
            );
        }

        return $value;
    }

    /**
     * Remove sensitive fields recursively from an audit snapshot.
     *
     * Callers should still construct explicit, minimal snapshots rather
     * than passing complete request or model serialization.
     *
     * @param array<string, mixed>|null $snapshot Snapshot data.
     * @return array<string, mixed>|null
     */
    private function sanitizeSnapshot(?array $snapshot): ?array
    {
        if ($snapshot === null) {
            return null;
        }

        $sanitized = [];

        foreach ($snapshot as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $value = $this->sanitizeNestedArray($value);
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    /**
     * Sanitize nested arrays in a snapshot.
     *
     * @param array<array-key, mixed> $data Nested snapshot data.
     * @return array<array-key, mixed>
     */
    private function sanitizeNestedArray(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->sanitizeNestedArray($value)
                : $value;
        }

        return $sanitized;
    }

    /**
     * Determine whether a snapshot key may contain credentials or secrets.
     *
     * @param string $key Snapshot field name.
     */
    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(
            (string) preg_replace('/[^a-z0-9]/i', '', $key)
        );

        foreach (
            [
                'password',
                'passwd',
                'secret',
                'token',
                'credential',
                'authorization',
                'cookie',
                'sessionid',
                'csrf',
            ] as $sensitiveTerm
        ) {
            if (str_contains($normalized, $sensitiveTerm)) {
                return true;
            }
        }

        return false;
    }

    
    /**
     * List audit logs using validated repository filters.
     *
     * @param array<string, mixed> $input Listing parameters.
     */
    private function listLogs(array $input): Result
    {
        $filters = $input['filters'] ?? [];
        $limit = $input['limit'] ?? 20;
        $offset = $input['offset'] ?? 0;
        $page = $input['page'] ?? 1;
        $perPage = $input['per_page'] ?? 20;

        if (!is_array($filters)) {
            throw new InvalidArgumentException(
                'Audit filters must be an array.'
            );
        }

        if (
            !is_int($limit)
            || $limit < 1
            || $limit > 100
            || !is_int($offset)
            || $offset < 0
            || !is_int($page)
            || $page < 1
            || !is_int($perPage)
            || $perPage < 1
            || $perPage > 100
        ) {
            throw new InvalidArgumentException(
                'Invalid audit pagination parameters.'
            );
        }

        $total = $this->auditLogRepository->count($filters);
        $items = $this->auditLogRepository->paginate(
            $filters,
            $limit,
            $offset
        );

        return Result::success([
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total === 0
                    ? 0
                    : (int) ceil($total / $perPage),
            ],
        ]);
    }
}