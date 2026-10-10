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

    private int $depth = 0;

    /** @var list<callable(): void> */
    private array $afterCommitCallbacks = [];

    /** @var array<int, int> Callback count when each nested scope began. */
    private array $callbackCheckpoints = [];

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection
            ?? Database::getInstance()->getConnection();
    }

    /**
     * Execute a callback inside a transaction scope.
     *
     * @throws Throwable
     */
    public function run(callable $callback): mixed
    {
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
     * Queue a callback for execution after the outermost commit.
     *
     * Callbacks registered inside a rolled-back scope are discarded.
     *
     * @param callable(): void $callback Callback to execute after commit.
     */
    public function afterCommit(callable $callback): void
    {
        if ($this->depth === 0) {
            $this->executeAfterCommitCallbacks([$callback]);

            return;
        }

        $this->afterCommitCallbacks[] = $callback;
    }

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
            $this->afterCommitCallbacks = [];
            $this->callbackCheckpoints = [];

            return;
        }

        $nextDepth = $this->depth + 1;

        $this->createSavepoint($this->savepointName($nextDepth));
        $this->depth = $nextDepth;
        $this->callbackCheckpoints[$nextDepth] =
            count($this->afterCommitCallbacks);
    }

    public function commit(): void
    {
        if ($this->depth === 0) {
            throw new RuntimeException(
                'No active database transaction to commit.'
            );
        }

        if ($this->depth > 1) {
            $savepoint = $this->savepointName($this->depth);

            $this->releaseSavepoint($savepoint);
            unset($this->callbackCheckpoints[$this->depth]);
            $this->depth--;

            return;
        }

        $this->connection->commit();
        $this->depth = 0;

        $callbacks = $this->afterCommitCallbacks;
        $this->afterCommitCallbacks = [];
        $this->callbackCheckpoints = [];

        $this->executeAfterCommitCallbacks($callbacks);
    }

    public function rollback(): void
    {
        if ($this->depth === 0) {
            return;
        }

        if ($this->depth === 1) {
            try {
                if ($this->connection->inTransaction()) {
                    $this->connection->rollBack();
                }
            } finally {
                $this->depth = 0;
                $this->afterCommitCallbacks = [];
                $this->callbackCheckpoints = [];
            }

            return;
        }

        $depth = $this->depth;
        $savepoint = $this->savepointName($depth);
        $checkpoint = $this->callbackCheckpoints[$depth] ?? 0;

        try {
            $this->rollbackToSavepoint($savepoint);
            $this->releaseSavepoint($savepoint);
        } finally {
            $this->afterCommitCallbacks = array_slice(
                $this->afterCommitCallbacks,
                0,
                $checkpoint
            );

            unset($this->callbackCheckpoints[$depth]);
            $this->depth--;
        }
    }

    public function isActive(): bool
    {
        return $this->depth > 0;
    }

    public function depth(): int
    {
        return $this->depth;
    }

    public function connection(): PDO
    {
        return $this->connection;
    }

    /**
     * Run post-commit callbacks without changing the outcome of a committed
     * database transaction when a callback fails.
     *
     * @param list<callable(): void> $callbacks
     */
    private function executeAfterCommitCallbacks(array $callbacks): void
    {
        foreach ($callbacks as $callback) {
            try {
                $callback();
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'After-commit callback failed: exception=%s',
                    $exception::class
                ));
            }
        }
    }

    private function savepointName(int $depth): string
    {
        return 'app_transaction_' . $depth;
    }

    private function createSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

    private function rollbackToSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'ROLLBACK TO SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

    private function releaseSavepoint(string $savepoint): void
    {
        $this->connection->exec(
            'RELEASE SAVEPOINT ' . $this->quoteSavepoint($savepoint)
        );
    }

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