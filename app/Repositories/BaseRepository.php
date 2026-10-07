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
     * Execute a prepared statement.
     *
     * @param string $sql
     * @param array<string, mixed> $parameters
     * @return PDOStatement
     */
    protected function execute(
        string $sql,
        array $parameters = []
    ): PDOStatement {
        $statement = $this->db->prepare($sql);

        foreach ($parameters as $parameter => $value) {
            $statement->bindValue(
                is_int($parameter)
                    ? $parameter + 1
                    : $parameter,
                $value,
                $this->getParameterType($value)
            );
        }

        $statement->execute();

        return $statement;
    }

    /**
     * Resolve the PDO parameter type from the PHP value.
     *
     * @param mixed $value Parameter value.
     * @return int PDO parameter type.
     */
    private function getParameterType(mixed $value): int
    {
        return match (true) {
            $value === null => PDO::PARAM_NULL,
            is_bool($value) => PDO::PARAM_BOOL,
            is_int($value) => PDO::PARAM_INT,
            default => PDO::PARAM_STR,
        };
    }

    /**
     * Execute a query and return all rows.
     *
     * @param string $sql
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
     *
     * @param string $sql
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>|null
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
     *
     * @param string $sql
     * @param array<string, mixed> $parameters
     * @return mixed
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
     * Insert a record into the configured table.
     *
     * @param array<string, mixed> $data
     * @return int|string
     */
    protected function insertRecord(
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
     * @param int|string $id
     * @param array<string, mixed> $data
     * @return int
     */
    protected function updateRecord(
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
            'UPDATE %s
             SET %s
             WHERE %s = :primary_key_value',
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
     * @param int|string $id
     * @return int
     */
    protected function deleteRecord(
        int|string $id
    ): int {
        $sql = sprintf(
            'DELETE FROM %s
             WHERE %s = :id',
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
     * Check whether a record exists by primary key.
     *
     * @param int|string $id
     * @return bool
     */
    protected function recordExists(
        int|string $id
    ): bool {
        $sql = sprintf(
            'SELECT 1
             FROM %s
             WHERE %s = :id
             LIMIT 1',
            $this->quoteIdentifier($this->table),
            $this->quoteIdentifier($this->primaryKey)
        );

        return $this->fetchColumn(
            $sql,
            [
                'id' => $id,
            ]
        ) !== null;
    }

    /**
     * Quote an SQL identifier safely.
     *
     * @param string $identifier
     * @return string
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
     *
     * @return string
     */
    protected function table(): string
    {
        return $this->table;
    }

    /**
     * Return the configured primary key.
     *
     * @return string
     */
    protected function primaryKey(): string
    {
        return $this->primaryKey;
    }
}