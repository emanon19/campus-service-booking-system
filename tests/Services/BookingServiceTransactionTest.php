<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use App\Database\Database;
use App\Support\Transaction;

final class BookingServiceTransactionTest
{
    public function testTransactionRollsBackOnException(): void
    {
        $transaction = new Transaction(
            Database::getInstance()->getConnection()
        );

        $thrown = false;

        try {
            $transaction->run(
                static function (): void {
                    throw new RuntimeException(
                        'Forced transaction failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            $thrown = $exception->getMessage()
                === 'Forced transaction failure.';
        }

        assert(
            $thrown,
            'Transaction exception was not propagated.'
        );

        assert(
            !$transaction->isActive(),
            'Transaction remained active after rollback.'
        );
    }

    public function testTransactionCommitsSuccessfully(): void
    {
        $transaction = new Transaction(
            Database::getInstance()->getConnection()
        );

        $result = $transaction->run(
            static fn (): string => 'committed'
        );

        assert(
            $result === 'committed',
            'Transaction result was not returned.'
        );

        assert(
            !$transaction->isActive(),
            'Transaction remained active after commit.'
        );
    }
}

$test = new BookingServiceTransactionTest();

$test->testTransactionRollsBackOnException();
$test->testTransactionCommitsSuccessfully();

echo "PASS: Booking service transaction behavior.\n";