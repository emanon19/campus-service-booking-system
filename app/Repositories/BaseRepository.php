<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Database;
use PDO;
use PDOStatement;
use RuntimeException;

abstract class BaseRepository implements RepositoryInterface
{
    protected PDO $db;

    protected string $table;

    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Find a single record by primary key.
     */
    public function find(
        int|string $id
    ): ?array {
        $sql = sprintf(
            'SELECT * FROM %s WHERE %s = :id LIMIT 1',
            $this->quoteIdentifier($this->table),
            $this->quoteIdentifier($this->primaryKey)
        );

        $statement = $this->execute(
            $sql,
            [
                'id' => $id,
            ]
        );

        $result = $statement->fetch();

        return $result !== false
            ? $result
            : null;
    }

    /**
     * Find all records.
     */
    public function all(): array
    {
        $sql = sprintf(
            'SELECT * FROM %s',
            $this->quoteIdentifier($this->table)
        );

        return $this->execute($sql)->fetchAll();
    }

    /**
     * Count all records.
     */
    public function count(): int
    {
        $sql = sprintf(
            'SELECT COUNT(*) FROM %s',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->execute($sql);

        return (int) $statement->fetchColumn();
    }

    /**
     * Insert a record.
     *
     * @return int|string Inserted primary key.
     */
    public function insert(
        array $data
    ): int|string {
        if ($data === []) {
            throw new RuntimeException(
                'Insert data cannot be empty.'
            );
        }

        $columns = array_keys($data);

        $quotedColumns = array_map(
            fn (string $column): string =>
                $this->quoteIdentifier($column),
            $columns
        );

        $placeholders = array_map(
            fn (string $column): string =>
                ':' . $column,
            $columns
        );

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING %s',
            $this->quoteIdentifier($this->table),
            implode(', ', $quotedColumns),
            implode(', ', $placeholders),
            $this->quoteIdentifier($this->primaryKey)
        );

        $statement = $this->execute(
            $sql,
            $data
        );

        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new RuntimeException(
                'Insert operation did not return a primary key.'
            );
        }

        return $id;
    }

    /**
     * Update a record by primary key.
     *
     * @return int Number of affected rows.
     */
    public function update(
        int|string $id,
        array $data
    ): int {
        if ($data === []) {
            throw new RuntimeException(
                'Update data cannot be empty.'
            );
        }

        $assignments = [];

        $parameters = [
            'primary_key_value' => $id,
        ];

        foreach ($data as $column => $value) {
            $parameter = 'field_' . $column;

            $assignments[] = sprintf(
                '%s = :%s',
                $this->quoteIdentifier($column),
                $parameter
            );

            $parameters[$parameter] = $value;
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :primary_key_value',
            $this->quoteIdentifier($this->table),
            implode(', ', $assignments),
            $this->quoteIdentifier($this->primaryKey)
        );

        return $this->execute(
            $sql,
            $parameters
        )->rowCount();
    }

    /**
     * Delete a record by primary key.
     *
     * @return int Number of affected rows.
     */
    public function delete(
        int|string $id
    ): int {
        $sql = sprintf(
            'DELETE FROM %s WHERE %s = :id',
            $this->quoteIdentifier($this->table),
            $this->quoteIdentifier($this->primaryKey)
        );

        return $this->execute(
            $sql,
            [
                'id' => $id,
            ]
        )->rowCount();
    }

    /**
     * Check whether a record exists.
     */
    public function exists(
        int|string $id
    ): bool {
        $sql = sprintf(
            'SELECT 1 FROM %s WHERE %s = :id LIMIT 1',
            $this->quoteIdentifier($this->table),
            $this->quoteIdentifier($this->primaryKey)
        );

        $statement = $this->execute(
            $sql,
            [
                'id' => $id,
            ]
        );

        return $statement->fetchColumn() !== false;
    }

    /**
     * Execute a prepared statement.
     */
    protected function execute(
        string $sql,
        array $parameters = []
    ): PDOStatement {
        $statement = $this->db->prepare($sql);

        $statement->execute($parameters);

        return $statement;
    }

    /**
     * Execute a query and return all rows.
     *
     * @param array<string, mixed> $parameters
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(
        string $sql,
        array $parameters = []
    ): array {
        return $this->execute(
            $sql,
            $parameters
        )->fetchAll();
    }

    /**
     * Execute a query and return the first row.
     */
    protected function fetchOne(
        string $sql,
        array $parameters = []
    ): ?array {
        $result = $this->execute(
            $sql,
            $parameters
        )->fetch();

        return $result !== false
            ? $result
            : null;
    }

    /**
     * Execute a query and return the first column.
     */
    protected function fetchColumn(
        string $sql,
        array $parameters = []
    ): mixed {
        $result = $this->execute(
            $sql,
            $parameters
        )->fetchColumn();

        return $result !== false
            ? $result
            : null;
    }

    /**
     * Quote an SQL identifier safely.
     *
     * Identifiers cannot be bound as PDO parameters,
     * so only valid PostgreSQL identifier names are accepted.
     */
    protected function quoteIdentifier(
        string $identifier
    ): string {
        if (
            !preg_match(
                '/^[A-Za-z_][A-Za-z0-9_]*$/',
                $identifier
            )
        ) {
            throw new RuntimeException(
                sprintf(
                    'Invalid SQL identifier: %s',
                    $identifier
                )
            );
        }

        return '"' . $identifier . '"';
    }

    /**
     * Return the configured table name.
     */
    protected function table(): string
    {
        return $this->table;
    }

    /**
     * Return the configured primary key.
     */
    protected function primaryKey(): string
    {
        return $this->primaryKey;
    }
}