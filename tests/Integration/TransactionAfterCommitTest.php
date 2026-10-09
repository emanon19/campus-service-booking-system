<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Application;
use App\Database\Database;
use App\Support\Transaction;

Application::getInstance()->boot();

$transaction = new Transaction(
    Database::getInstance()->getConnection()
);

$failures = 0;

/**
 * Assert an after-commit contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertAfterCommit(string $name, bool $condition): void
{
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";

        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}

$rootCalls = 0;

$transaction->run(
    function () use ($transaction, &$rootCalls): void {
        $transaction->afterCommit(
            static function () use (&$rootCalls, $transaction): void {
                if ($transaction->isActive()) {
                    throw new RuntimeException(
                        'Callback ran before the outer commit.'
                    );
                }

                $rootCalls++;
            }
        );

        assertAfterCommit(
            'Root callback waits until commit.',
            $rootCalls === 0
        );
    }
);

assertAfterCommit(
    'Root callback runs once after commit.',
    $rootCalls === 1
);

$nestedCalls = 0;

$transaction->run(
    function () use ($transaction, &$nestedCalls): void {
        $transaction->run(
            function () use ($transaction, &$nestedCalls): void {
                $transaction->afterCommit(
                    static function () use (&$nestedCalls): void {
                        $nestedCalls++;
                    }
                );

                assertAfterCommit(
                    'Nested callback waits for the outer commit.',
                    $nestedCalls === 0
                );
            }
        );

        assertAfterCommit(
            'Nested commit does not dispatch early.',
            $nestedCalls === 0
        );
    }
);

assertAfterCommit(
    'Nested callback runs after outer commit.',
    $nestedCalls === 1
);

$rolledBackNestedCalls = 0;

$transaction->run(
    function () use (
        $transaction,
        &$rolledBackNestedCalls
    ): void {
        try {
            $transaction->run(
                function () use (
                    $transaction,
                    &$rolledBackNestedCalls
                ): void {
                    $transaction->afterCommit(
                        static function () use (
                            &$rolledBackNestedCalls
                        ): void {
                            $rolledBackNestedCalls++;
                        }
                    );

                    throw new RuntimeException(
                        'Intentional nested rollback.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            if (
                $exception->getMessage()
                !== 'Intentional nested rollback.'
            ) {
                throw $exception;
            }
        }
    }
);

assertAfterCommit(
    'Nested rollback discards its callbacks.',
    $rolledBackNestedCalls === 0
);

$rootRollbackCalls = 0;

try {
    $transaction->run(
        function () use (
            $transaction,
            &$rootRollbackCalls
        ): void {
            $transaction->afterCommit(
                static function () use (&$rootRollbackCalls): void {
                    $rootRollbackCalls++;
                }
            );

            throw new RuntimeException(
                'Intentional root rollback.'
            );
        }
    );
} catch (RuntimeException $exception) {
    if ($exception->getMessage() !== 'Intentional root rollback.') {
        throw $exception;
    }
}

assertAfterCommit(
    'Root rollback discards its callbacks.',
    $rootRollbackCalls === 0
);

$committedDespiteCallbackFailure = false;

$transaction->run(
    function () use (
        $transaction,
        &$committedDespiteCallbackFailure
    ): void {
        $transaction->afterCommit(
            static function (): void {
                throw new RuntimeException(
                    'Intentional post-commit callback failure.'
                );
            }
        );

        $transaction->afterCommit(
            static function () use (
                &$committedDespiteCallbackFailure
            ): void {
                $committedDespiteCallbackFailure = true;
            }
        );
    }
);

assertAfterCommit(
    'Callback failure does not prevent later callbacks.',
    $committedDespiteCallbackFailure
);

assertAfterCommit(
    'Transaction is inactive after all tests.',
    !$transaction->isActive() && $transaction->depth() === 0
);

echo "\n";

if ($failures > 0) {
    echo "After-commit tests failed: {$failures}\n";
    exit(1);
}

echo "All after-commit tests passed.\n";