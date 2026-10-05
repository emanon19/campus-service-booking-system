<?php

declare(strict_types=1);

namespace App\Support;

use App\Database\Database;
use PDO;
use Throwable;

final class Transaction
{
    private PDO $connection;

    public function __construct(
        ?PDO $connection = null
    ) {
        $this->connection = $connection
            ?? Database::getInstance()->getConnection();
    }

    /**
     * Execute a callback inside a database transaction.
     *
     * The transaction is committed when the callback
     * completes successfully.
     *
     * Any Throwable causes the transaction to roll back
     * and the original exception is rethrown.
     */
    public function run(
        callable $callback
    ): mixed {
        $this->begin();

        try {
            $result = $callback($this->connection);

            $this->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    /**
     * Begin a transaction.
     */
    public function begin(): void
    {
        if ($this->connection->inTransaction()) {
            throw new \RuntimeException(
                'A database transaction is already active.'
            );
        }

        $this->connection->beginTransaction();
    }

    /**
     * Commit the current transaction.
     */
    public function commit(): void
    {
        if (!$this->connection->inTransaction()) {
            throw new \RuntimeException(
                'No active database transaction to commit.'
            );
        }

        $this->connection->commit();
    }

    /**
     * Roll back the current transaction.
     */
    public function rollback(): void
    {
        if ($this->connection->inTransaction()) {
            $this->connection->rollBack();
        }
    }

    /**
     * Check whether a transaction is active.
     */
    public function isActive(): bool
    {
        return $this->connection->inTransaction();
    }

    /**
     * Get the underlying PDO connection.
     *
     * Intended for infrastructure-level use only.
     */
    public function connection(): PDO
    {
        return $this->connection;
    }
}