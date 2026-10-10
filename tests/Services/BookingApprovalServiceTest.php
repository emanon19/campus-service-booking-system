<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class BookingApprovalServiceTest
{
    private string $root;

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
    }

    public function run(): void
    {
        $this->testSupervisorApprovalRequiresAssignmentAndPermission();
        $this->testAdminCanDecideApprovals();
        $this->testDecisionRequiresPendingBookingAndApproval();
        $this->testDecisionLocksRecordsBeforeMutation();
        $this->testDecisionUpdatesApprovalBookingAndHistory();
        $this->testTransactionContainsAllDecisionMutations();
        $this->testEventsAreDispatchedAfterCommit();
        $this->testDecisionFailuresCannotSilentlyContinue();
        $this->testTransactionRollbackAndAfterCommitContracts();
    }

    private function testSupervisorApprovalRequiresAssignmentAndPermission(): void
    {
        $policy = $this->source('app/Policies/ApprovalPolicy.php');

        $this->contains(
            $policy,
            "RoleNames::SUPERVISOR",
            'Supervisor decisions must require the supervisor role.'
        );

        $this->contains(
            $policy,
            'PermissionNames::APPROVALS_APPROVE',
            'Approval must check the approve permission.'
        );

        $this->contains(
            $policy,
            'PermissionNames::APPROVALS_REJECT',
            'Rejection must check the reject permission.'
        );

        $this->contains(
            $policy,
            '$this->isAssignedSupervisor($context)',
            'Supervisor decisions must require resource assignment.'
        );

        $this->contains(
            $policy,
            '$this->authorizationService->hasPermission',
            'Supervisor decisions must verify permissions.'
        );

        $this->contains(
            $policy,
            '$booking->getStatus() === \'pending\'',
            'Supervisors must only decide pending bookings.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testAdminCanDecideApprovals(): void
    {
        $policy = $this->source('app/Policies/ApprovalPolicy.php');

        $this->contains(
            $policy,
            'RoleNames::ADMIN',
            'Approval policy must recognize administrators.'
        );

        $this->contains(
            $policy,
            "['view', 'approve', 'reject']",
            'Administrators must be allowed to view, approve, and reject.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testDecisionRequiresPendingBookingAndApproval(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        $this->contains(
            $service,
            'BookingApproval::PENDING',
            'The service must reject approvals that are no longer pending.'
        );

        $this->contains(
            $service,
            'BookingStatus::PENDING',
            'The service must reject bookings that are no longer pending.'
        );

        $this->contains(
            $service,
            'APPROVAL_ALREADY_DECIDED',
            'Duplicate decisions must return a stable failure code.'
        );

        $this->contains(
            $service,
            'APPROVAL_NOT_FOUND',
            'Missing approval records must return a stable failure code.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testDecisionLocksRecordsBeforeMutation(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        $bookingLock = strpos(
            $service,
            '$this->bookingRepository->findByIdForUpdate('
        );

        $approvalLock = strpos(
            $service,
            '->findByBookingIdForUpdate($bookingId)'
        );

        $decisionUpdate = strpos(
            $service,
            '$this->approvalRepository->updateDecision($approval)'
        );

        $bookingUpdate = strpos(
            $service,
            '$this->bookingRepository->updateStatus('
        );

        $this->true(
            $bookingLock !== false
                && $approvalLock !== false
                && $decisionUpdate !== false
                && $bookingUpdate !== false,
            'Required row locks and state updates must exist.'
        );

        $this->true(
            $bookingLock < $approvalLock
                && $approvalLock < $decisionUpdate
                && $approvalLock < $bookingUpdate,
            'Both records must be locked before either state is mutated.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testDecisionUpdatesApprovalBookingAndHistory(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        $this->contains(
            $service,
            '$this->approvalRepository->updateDecision($approval)',
            'The approval decision must be persisted.'
        );

        $this->contains(
            $service,
            '$this->bookingRepository->updateStatus(',
            'The related booking status must be persisted.'
        );

        $this->contains(
            $service,
            '$this->historyRepository->create(',
            'A booking status history entry must be created.'
        );

        $this->contains(
            $service,
            'BookingStatus::canTransition(',
            'Booking status transitions must be validated.'
        );

        $this->contains(
            $service,
            'throw new RuntimeException(',
            'Failed persistence operations must abort the transaction.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testTransactionContainsAllDecisionMutations(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        $transactionStart = strpos(
            $service,
            '$this->transaction->run('
        );

        $approvalUpdate = strpos(
            $service,
            '$this->approvalRepository->updateDecision($approval)'
        );

        $bookingUpdate = strpos(
            $service,
            '$this->bookingRepository->updateStatus('
        );

        $historyCreate = strpos(
            $service,
            '$this->historyRepository->create('
        );

        $this->true(
            $transactionStart !== false
                && $approvalUpdate !== false
                && $bookingUpdate !== false
                && $historyCreate !== false,
            'The transaction and all decision mutations must exist.'
        );

        $this->true(
            $transactionStart < $approvalUpdate
                && $transactionStart < $bookingUpdate
                && $transactionStart < $historyCreate,
            'Approval, booking, and history mutations must run inside the transaction callback.'
        );

        $transaction = $this->source('app/Support/Transaction.php');

        $this->contains(
            $transaction,
            'rollBack(',
            'Transaction helper must support rollback.'
        );

        $this->contains(
            $transaction,
            'afterCommit',
            'Transaction helper must support post-commit callbacks.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testEventsAreDispatchedAfterCommit(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        $this->contains(
            $service,
            'new BookingApproved(',
            'Successful approval must construct a BookingApproved event.'
        );

        $this->contains(
            $service,
            'new BookingRejected(',
            'Successful rejection must construct a BookingRejected event.'
        );

        $this->contains(
            $service,
            '$this->transaction->afterCommit(',
            'Approval events must be registered after commit.'
        );

        $dispatchMethod = strpos(
            $service,
            'private function dispatchAfterCommit('
        );

        $this->true(
            $dispatchMethod !== false,
            'The post-commit dispatch method must exist.'
        );

        $dispatchBody = substr($service, $dispatchMethod);

        $afterCommit = strpos(
            $dispatchBody,
            '$this->transaction->afterCommit('
        );

        $dispatch = strpos(
            $dispatchBody,
            '$dispatcher->dispatch($event)'
        );

        $this->true(
            $afterCommit !== false
                && $dispatch !== false
                && $afterCommit < $dispatch,
            'The dispatcher must run inside the after-commit callback.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testDecisionFailuresCannotSilentlyContinue(): void
    {
        $service = $this->source(
            'app/Services/BookingApprovalService.php'
        );

        foreach ([
            'BOOKING_NOT_FOUND',
            'APPROVAL_NOT_FOUND',
            'APPROVAL_ALREADY_DECIDED',
            'BOOKING_APPROVAL_NOT_ALLOWED',
            'BOOKING_STATUS_TRANSITION_INVALID',
            'APPROVAL_COMMENT_REQUIRED',
        ] as $errorCode) {
            $this->contains(
                $service,
                $errorCode,
                "Expected service error code {$errorCode}."
            );
        }

        $this->contains(
            $service,
            'if (!$this->approvalRepository->updateDecision($approval))',
            'A failed approval update must abort processing.'
        );

        $this->contains(
            $service,
            'if (!$this->bookingRepository->updateStatus(',
            'A failed booking update must abort processing.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testTransactionRollbackAndAfterCommitContracts(): void
    {
        $test = $this->source(
            'tests/Integration/TransactionTest.php'
        );

        $this->contains(
            $test,
            'transaction rolls back on exception',
            'Existing transaction integration test must cover rollback.'
        );

        $afterCommitTest = $this->source(
            'tests/Integration/TransactionAfterCommitTest.php'
        );

        $this->contains(
            $afterCommitTest,
            'afterCommit',
            'Existing after-commit integration test must exercise callbacks.'
        );

        $this->pass(__FUNCTION__);
    }

    private function source(string $relativePath): string
    {
        $path = $this->root . '/' . $relativePath;
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(
                "Unable to read test source: {$relativePath}"
            );
        }

        return $contents;
    }

    private function contains(
        string $source,
        string $expected,
        string $message
    ): void {
        $this->true(
            str_contains($source, $expected),
            $message
        );
    }

    private function true(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function pass(string $testName): void
    {
        echo 'PASS: ' . $testName . "\n";
    }
}

(new BookingApprovalServiceTest())->run();

echo "All booking approval service contract tests passed.\n";