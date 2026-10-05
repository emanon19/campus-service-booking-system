<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Application;
use App\Support\Transaction;
use PDO;
use RuntimeException;

Application::getInstance()->boot();

$db = \App\Database\Database::getInstance()->getConnection();

/*
|--------------------------------------------------------------------------
| Temporary test table
|--------------------------------------------------------------------------
*/

$tableName = 'transaction_helper_test';

$db->exec(
    'CREATE TEMPORARY TABLE "' . $tableName . '" (
        id SERIAL PRIMARY KEY,
        value VARCHAR(100) NOT NULL
    )'
);

$transaction = new Transaction($db);

/*
|--------------------------------------------------------------------------
| Test 1: Initial state
|--------------------------------------------------------------------------
*/

if ($transaction->isActive()) {
    echo "FAIL: transaction should initially be inactive.\n";
    exit(1);
}

if ($transaction->depth() !== 0) {
    echo "FAIL: initial transaction depth should be zero.\n";
    exit(1);
}

echo "PASS: initial transaction state is correct.\n";

/*
|--------------------------------------------------------------------------
| Test 2: Basic transaction commit
|--------------------------------------------------------------------------
*/

$result = $transaction->run(
    static function (PDO $connection) use ($tableName): string {
        $statement = $connection->prepare(
            'INSERT INTO "' . $tableName . '" (value)
             VALUES (:value)
             RETURNING value'
        );

        $statement->execute([
            'value' => 'committed',
        ]);

        return (string) $statement->fetchColumn();
    }
);

if ($result !== 'committed') {
    echo "FAIL: transaction did not return callback result.\n";
    exit(1);
}

$count = (int) $db
    ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
    ->fetchColumn();

if ($count !== 1) {
    echo "FAIL: committed transaction data was not persisted.\n";
    exit(1);
}

if ($transaction->isActive()) {
    echo "FAIL: transaction remained active after commit.\n";
    exit(1);
}

if ($transaction->depth() !== 0) {
    echo "FAIL: transaction depth was not reset after commit.\n";
    exit(1);
}

echo "PASS: basic transaction commits successfully.\n";

/*
|--------------------------------------------------------------------------
| Test 3: Rollback on exception
|--------------------------------------------------------------------------
*/

try {
    $transaction->run(
        static function (PDO $connection) use ($tableName): void {
            $statement = $connection->prepare(
                'INSERT INTO "' . $tableName . '" (value)
                 VALUES (:value)'
            );

            $statement->execute([
                'value' => 'should-not-exist',
            ]);

            throw new RuntimeException(
                'Intentional rollback test.'
            );
        }
    );

    echo "FAIL: transaction exception was not propagated.\n";
    exit(1);
} catch (RuntimeException $exception) {
    if ($exception->getMessage() !== 'Intentional rollback test.') {
        echo "FAIL: original exception was not preserved.\n";
        exit(1);
    }
}

$count = (int) $db
    ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
    ->fetchColumn();

if ($count !== 1) {
    echo "FAIL: failed transaction was not rolled back.\n";
    exit(1);
}

echo "PASS: transaction rolls back on exception.\n";

/*
|--------------------------------------------------------------------------
| Test 4: Nested transaction commit
|--------------------------------------------------------------------------
*/

$transaction->run(
    static function (PDO $connection) use ($tableName, $transaction): void {
        $statement = $connection->prepare(
            'INSERT INTO "' . $tableName . '" (value)
             VALUES (:value)'
        );

        $statement->execute([
            'value' => 'outer-before-nested',
        ]);

        if ($transaction->depth() !== 1) {
            throw new RuntimeException(
                'Outer transaction depth should be 1.'
            );
        }

        $transaction->run(
            static function (PDO $nestedConnection) use ($tableName, $transaction): void {
                if ($transaction->depth() !== 2) {
                    throw new RuntimeException(
                        'Nested transaction depth should be 2.'
                    );
                }

                $nestedStatement = $nestedConnection->prepare(
                    'INSERT INTO "' . $tableName . '" (value)
                     VALUES (:value)'
                );

                $nestedStatement->execute([
                    'value' => 'nested-committed',
                ]);
            }
        );

        if ($transaction->depth() !== 1) {
            throw new RuntimeException(
                'Transaction depth should return to 1 after nested commit.'
            );
        }

        $statement->execute([
            'value' => 'outer-after-nested',
        ]);
    }
);

$count = (int) $db
    ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
    ->fetchColumn();

if ($count !== 4) {
    echo "FAIL: nested transaction commit produced unexpected row count.\n";
    exit(1);
}

echo "PASS: nested transaction commits through savepoint.\n";

/*
|--------------------------------------------------------------------------
| Test 5: Nested rollback preserves outer transaction
|--------------------------------------------------------------------------
*/

$transaction->run(
    static function (PDO $connection) use ($tableName, $transaction): void {
        $statement = $connection->prepare(
            'INSERT INTO "' . $tableName . '" (value)
             VALUES (:value)'
        );

        $statement->execute([
            'value' => 'outer-before-failed-nested',
        ]);

        try {
            $transaction->run(
                static function (PDO $nestedConnection) use ($tableName): void {
                    $nestedStatement = $nestedConnection->prepare(
                        'INSERT INTO "' . $tableName . '" (value)
                         VALUES (:value)'
                    );

                    $nestedStatement->execute([
                        'value' => 'nested-should-rollback',
                    ]);

                    throw new RuntimeException(
                        'Intentional nested failure.'
                    );
                }
            );

            throw new RuntimeException(
                'Nested transaction exception was not propagated.'
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'Intentional nested failure.') {
                throw $exception;
            }
        }

        if (!$transaction->isActive()) {
            throw new RuntimeException(
                'Outer transaction should remain active after nested rollback.'
            );
        }

        if ($transaction->depth() !== 1) {
            throw new RuntimeException(
                'Transaction depth should return to 1 after nested rollback.'
            );
        }

        $statement->execute([
            'value' => 'outer-after-failed-nested',
        ]);
    }
);

$count = (int) $db
    ->query('SELECT COUNT(*) FROM "' . $tableName . '"')
    ->fetchColumn();

if ($count !== 6) {
    echo "FAIL: nested rollback did not preserve outer transaction correctly.\n";
    exit(1);
}

$nestedRows = (int) $db
    ->query(
        "SELECT COUNT(*)
         FROM \"{$tableName}\"
         WHERE value = 'nested-should-rollback'"
    )
    ->fetchColumn();

if ($nestedRows !== 0) {
    echo "FAIL: nested rolled-back data still exists.\n";
    exit(1);
}

echo "PASS: nested rollback preserves outer transaction.\n";

/*
|--------------------------------------------------------------------------
| Test 6: Manual begin/commit
|--------------------------------------------------------------------------
*/

$transaction->begin();

if (!$transaction->isActive()) {
    echo "FAIL: manual begin did not activate transaction.\n";
    exit(1);
}

if ($transaction->depth() !== 1) {
    echo "FAIL: manual begin did not set depth to one.\n";
    exit(1);
}

$statement = $db->prepare(
    'INSERT INTO "' . $tableName . '" (value)
     VALUES (:value)'
);

$statement->execute([
    'value' => 'manual-commit',
]);

$transaction->commit();

if ($transaction->isActive()) {
    echo "FAIL: manual commit left transaction active.\n";
    exit(1);
}

echo "PASS: manual begin and commit work.\n";

/*
|--------------------------------------------------------------------------
| Test 7: Manual rollback
|--------------------------------------------------------------------------
*/

$transaction->begin();

$statement->execute([
    'value' => 'manual-rollback',
]);

$transaction->rollback();

$manualRollbackRows = (int) $db
    ->query(
        "SELECT COUNT(*)
         FROM \"{$tableName}\"
         WHERE value = 'manual-rollback'"
    )
    ->fetchColumn();

if ($manualRollbackRows !== 0) {
    echo "FAIL: manual rollback did not remove inserted data.\n";
    exit(1);
}

echo "PASS: manual rollback works.\n";

/*
|--------------------------------------------------------------------------
| Test 8: Commit without active transaction
|--------------------------------------------------------------------------
*/

$commitRejected = false;

try {
    $transaction->commit();
} catch (RuntimeException) {
    $commitRejected = true;
}

if (!$commitRejected) {
    echo "FAIL: commit without active transaction should be rejected.\n";
    exit(1);
}

echo "PASS: invalid commit state is rejected.\n";

/*
|--------------------------------------------------------------------------
| Final state
|--------------------------------------------------------------------------
*/

if ($transaction->isActive()) {
    echo "FAIL: transaction should be inactive at test completion.\n";
    exit(1);
}

if ($transaction->depth() !== 0) {
    echo "FAIL: transaction depth should be zero at test completion.\n";
    exit(1);
}

echo "\nAll transaction helper tests passed.\n";