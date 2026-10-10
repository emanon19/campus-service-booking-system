<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;

final class AuditLogRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct();

        $this->table = 'audit_logs';
    }

    /**
     * Create an immutable audit log entry.
     *
     * @param array{
     *     user_id?: int|null,
     *     action: string,
     *     entity_type?: string|null,
     *     entity_id?: int|null,
     *     old_data?: array<string, mixed>|null,
     *     new_data?: array<string, mixed>|null,
     *     ip_address?: string|null,
     *     user_agent?: string|null
     * } $data
     * @return int|string
     */
    public function create(array $data): int|string
    {
        $action = $data['action'] ?? '';

        if (!is_string($action) || trim($action) === '') {
            throw new InvalidArgumentException(
                'Audit log action must be a non-empty string.'
            );
        }

        $record = [
            'user_id' => $data['user_id'] ?? null,
            'action' => trim($action),
            'entity_type' => $data['entity_type'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'old_data' => $this->encodeJson(
                $data['old_data'] ?? null
            ),
            'new_data' => $this->encodeJson(
                $data['new_data'] ?? null
            ),
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
        ];

        return $this->insertRecord($record);
    }

    /**
     * Find an audit log by its primary key.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        return $this->fetchOne(
            'SELECT
                id,
                user_id,
                action,
                entity_type,
                entity_id,
                old_data,
                new_data,
                host(ip_address) AS ip_address,
                user_agent,
                created_at
             FROM audit_logs
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * Retrieve audit logs using validated filters and pagination.
     *
     * Supported filters: user_id, action, entity_type, entity_id,
     * created_from, and created_to.
     *
     * @param array{
     *     user_id?: int,
     *     action?: string,
     *     entity_type?: string,
     *     entity_id?: int,
     *     created_from?: string,
     *     created_to?: string
     * } $filters
     * @param int $limit
     * @param int $offset
     * @return array<int, array<string, mixed>>
     */
    public function paginate(
        array $filters = [],
        int $limit = 50,
        int $offset = 0
    ): array {
        if ($limit < 1 || $limit > 100) {
            throw new InvalidArgumentException(
                'Audit log page size must be between 1 and 100.'
            );
        }

        if ($offset < 0) {
            throw new InvalidArgumentException(
                'Audit log offset cannot be negative.'
            );
        }

        [$where, $parameters] = $this->buildFilters($filters);

        $parameters['limit'] = $limit;
        $parameters['offset'] = $offset;

        return $this->fetchAll(
            'SELECT
                id,
                user_id,
                action,
                entity_type,
                entity_id,
                old_data,
                new_data,
                host(ip_address) AS ip_address,
                user_agent,
                created_at
             FROM audit_logs'
                . $where .
            ' ORDER BY created_at DESC, id DESC
              LIMIT :limit OFFSET :offset',
            $parameters
        );
    }

    /**
     * Count audit logs matching the supplied filters.
     *
     * @param array{
     *     user_id?: int,
     *     action?: string,
     *     entity_type?: string,
     *     entity_id?: int,
     *     created_from?: string,
     *     created_to?: string
     * } $filters
     * @return int
     */
    public function count(array $filters = []): int
    {
        [$where, $parameters] = $this->buildFilters($filters);

        return (int) $this->fetchColumn(
            'SELECT COUNT(*)
             FROM audit_logs' . $where,
            $parameters
        );
    }

    /**
     * Build SQL conditions from supported audit log filters.
     *
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $allowedFilters = [
            'user_id',
            'action',
            'entity_type',
            'entity_id',
            'created_from',
            'created_to',
        ];

        foreach ($filters as $key => $value) {
            if (!in_array($key, $allowedFilters, true)) {
                throw new InvalidArgumentException(
                    sprintf('Unsupported audit log filter: %s', $key)
                );
            }

            if ($value === null || $value === '') {
                throw new InvalidArgumentException(
                    sprintf('Audit log filter "%s" cannot be empty.', $key)
                );
            }
        }

        $conditions = [];
        $parameters = [];

        foreach (['user_id', 'entity_id'] as $field) {
            if (!array_key_exists($field, $filters)) {
                continue;
            }

            if (!is_int($filters[$field]) || $filters[$field] < 1) {
                throw new InvalidArgumentException(
                    sprintf('Audit log filter "%s" must be a positive integer.', $field)
                );
            }

            $conditions[] = $field . ' = :' . $field;
            $parameters[$field] = $filters[$field];
        }

        foreach (['action', 'entity_type'] as $field) {
            if (!array_key_exists($field, $filters)) {
                continue;
            }

            if (!is_string($filters[$field])) {
                throw new InvalidArgumentException(
                    sprintf('Audit log filter "%s" must be a string.', $field)
                );
            }

            $conditions[] = $field . ' = :' . $field;
            $parameters[$field] = $filters[$field];
        }

        foreach (
            [
                'created_from' => 'created_at >= :created_from',
                'created_to' => 'created_at <= :created_to',
            ] as $field => $condition
        ) {
            if (!array_key_exists($field, $filters)) {
                continue;
            }

            if (
                !is_string($filters[$field])
                || trim($filters[$field]) === ''
            ) {
                throw new InvalidArgumentException(
                    sprintf('Audit log filter "%s" must be a non-empty date string.', $field)
                );
            }

            $conditions[] = $condition;
            $parameters[$field] = $filters[$field];
        }

        if (
            isset($filters['created_from'], $filters['created_to'])
            && strtotime($filters['created_from']) !== false
            && strtotime($filters['created_to']) !== false
            && strtotime($filters['created_from']) > strtotime($filters['created_to'])
        ) {
            throw new InvalidArgumentException(
                'Audit log start date cannot be later than the end date.'
            );
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $parameters];
    }

    /**
     * Encode structured audit data for PostgreSQL JSONB columns.
     *
     * @param array<string, mixed>|null $data
     * @return string|null
     */
    private function encodeJson(?array $data): ?string
    {
        if ($data === null) {
            return null;
        }

        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        );
    }
}