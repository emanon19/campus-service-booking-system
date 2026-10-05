<?php

declare(strict_types=1);

namespace App\Support;

use App\Database\Database;
use PDO;
use RuntimeException;
use Throwable;

final class Transaction
{
    private PDO $connection;

    /**
     * Current transaction nesting depth.
     *
     * 0 = no transaction
     * 1 = root transaction
     * 2+ = nested transaction using savepoints
     */
    private int $depth = 0;

    public function __construct(
        ?PDO $connection = null
    ) {
        $this->connection = $connection
            ?? Database::getInstance()->getConnection();
    }

    /**
     * Execute a callback inside a transaction scope.
     *
     * Root scope:
     *   BEGIN → callback → COMMIT
     *
     * Nested scope:
     *   SAVEPOINT → callback → RELEASE SAVEPOINT
     *
     * If the callback throws:
     *   Root scope → ROLLBACK
     *   Nested scope → ROLLBACK TO SAVEPOINT
     *
     * @throws Throwable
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
     * Begin a transaction scope.
     *
     * Starts a real database transaction for the root scope.
     * Uses a savepoint for nested scopes.
     */
    public function begin(): void
    {
        if ($this->depth === 0) {
            if ($this->connection->inTransaction()) {
                throw new RuntimeException(
                    'Database connection already has an unmanaged active transaction.'
                );
            }

            $this->connection->beginTransaction();
            $this->depth = 1;

            return;
        }

        $this->createSavepoint($this->savepointName($this->depth + 1));
        $this->depth++;
    }

    /**
     * Commit the current transaction scope.
     *
     * The root scope performs a real database COMMIT.
     * Nested scopes release their savepoint.
     */
    public function commit(): void
    {
        if ($this->depth === 0) {
            throw new RuntimeException(
                'No active database transaction to commit.'
            );
        }

        if ($this->depth === 1) {
            $this->connection->commit();
            $this->depth = 0;

            return;
        }

        $savepoint = $this->savepointName($this->depth);

        $this->releaseSavepoint($savepoint);
        $this->depth--;
    }

    /**
     * Roll back the current transaction scope.
     *
     * The root scope performs a real database ROLLBACK.
     * Nested scopes roll back to their savepoint.
     */
    public function rollback(): void
    {
        if ($this->depth === 0) {
            return;
        }

        if ($this->depth === 1) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            $this->depth = 0;

            return;
        }

        $savepoint = $this->savepointName($this->depth);

        try {
            $this->rollbackToSavepoint($savepoint);
            $this->releaseSavepoint($savepoint);
        } finally {
            $this->depth--;
        }
    }

    /**
     * Check whether a transaction scope is active.
     */
    public function isActive(): bool
    {
        return $this->depth > 0;
    }

    /**
     * Return the current transaction nesting depth.
     */
    public function depth(): int
    {
        return $this->depth;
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

    /**
     * Generate a deterministic savepoint name.
     */
    private function savepointName(int $depth): string
    {
        return 'app_transaction_' . $depth;
    }

    /**
     * Create a database savepoint.
     */
    private function createSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

    /**
     * Roll back to a database savepoint.
     */
    private function rollbackToSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'ROLLBACK TO SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

    /**
     * Release a database savepoint.
     */
    private function releaseSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'RELEASE SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

    /**
     * Savepoint names are generated internally.
     */
    private function quoteSavepoint(string $savepoint): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $savepoint)) {
            throw new RuntimeException(
                sprintf('Invalid savepoint name: %s', $savepoint)
            );
        }

        return $savepoint;
    }
}