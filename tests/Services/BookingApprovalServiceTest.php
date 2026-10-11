<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

$files = [
    'service' => $projectRoot . '/app/Services/BookingApprovalService.php',
    'policy' => $projectRoot . '/app/Policies/ApprovalPolicy.php',
    'approval repository' => $projectRoot . '/app/Repositories/BookingApprovalRepository.php',
    'booking repository' => $projectRoot . '/app/Repositories/BookingRepository.php',
    'history repository' => $projectRoot . '/app/Repositories/BookingStatusHistoryRepository.php',
    'approval model' => $projectRoot . '/app/Models/BookingApproval.php',
    'booking status' => $projectRoot . '/app/Support/BookingStatus.php',
];

$failures = 0;

/**
 * Assert a source-level booking approval contract.
 *
 * @param string $name Test description.
 * @param bool $condition Whether the contract is satisfied.
 */
function assertBookingApprovalContract(
    string $name,
    bool $condition
): void {
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";
        return;
    }

    $failures++;
    echo "FAIL: {$name}\n";
}


/**
 * Check whether source contains every required literal string.
 *
 * @param string $source Source code to inspect.
 * @param array<string> $needles Required literal strings.
 */
function containsAll(string $source, array $needles): bool
{
    foreach ($needles as $needle) {
        if (!is_string($needle)) {
            throw new InvalidArgumentException(
                'containsAll() expects only strings; received ' . get_debug_type($needle) . '.'
            );
        }

        if (!str_contains($source, $needle)) {
            return false;
        }
    }

    return true;
}

foreach ($files as $name => $path) {
    assertBookingApprovalContract(
        ucfirst($name) . ' file exists.',
        is_file($path)
    );
}

if ($failures > 0) {
    echo "\nBooking approval tests stopped: required files are missing.\n";
    exit(1);
}

$service = file_get_contents($files['service']);
$policy = file_get_contents($files['policy']);
$approvalRepository = file_get_contents($files['approval repository']);
$bookingRepository = file_get_contents($files['booking repository']);
$historyRepository = file_get_contents($files['history repository']);
$approvalModel = file_get_contents($files['approval model']);
$bookingStatus = file_get_contents($files['booking status']);

/*
 * 21.10.1 — Service entry points and input validation.
 */

assertBookingApprovalContract(
    'Approval service implements ServiceInterface.',
    str_contains($service, 'implements ServiceInterface')
);

assertBookingApprovalContract(
    'Approval service exposes execute().',
    str_contains($service, 'public function execute(array $input = []): Result')
);

assertBookingApprovalContract(
    'Approval service exposes decide().',
    str_contains($service, 'public function decide(array $input, string $decision): Result')
);

assertBookingApprovalContract(
    'Approval service supports approved and rejected decisions.',
    containsAll($service, [
        'BookingApproval::APPROVED',
        'BookingApproval::REJECTED',
    ])
);

assertBookingApprovalContract(
    'Unsupported actions are rejected.',
    str_contains($service, 'Unsupported booking approval service action: %s')
);

assertBookingApprovalContract(
    'Decision input is validated.',
    str_contains($service, '$this->validator->validateDecision(')
);

assertBookingApprovalContract(
    'User ID must be positive.',
    containsAll($service, [
        "'User ID'",
        '$this->requirePositiveId(',
    ])
);

assertBookingApprovalContract(
    'Booking ID must be positive.',
    containsAll($service, [
        "'Booking ID'",
        '$this->requirePositiveId(',
    ])
);

/*
 * 21.10.2 — Transaction and locking.
 */

assertBookingApprovalContract(
    'Decision executes within a transaction.',
    str_contains($service, '$this->transaction->run(')
);

assertBookingApprovalContract(
    'Booking row is locked before decision processing.',
    str_contains($service, 'findByIdForUpdate(')
);

assertBookingApprovalContract(
    'Approval row is locked before decision processing.',
    str_contains($service, 'findByBookingIdForUpdate(')
);

assertBookingApprovalContract(
    'Booking is loaded before approval assignment is checked.',
    (bool) preg_match(
        '/findByIdForUpdate\(\s*\$bookingId\s*\)[\s\S]*?findByBookingIdForUpdate\(\s*\$bookingId\s*\)/',
        $service
    )
);

assertBookingApprovalContract(
    'Missing booking returns BOOKING_NOT_FOUND.',
    containsAll($service, [
        "'BOOKING_NOT_FOUND'",
        'Booking not found.',
    ])
);

assertBookingApprovalContract(
    'Missing approval returns APPROVAL_NOT_FOUND.',
    containsAll($service, [
        "'APPROVAL_NOT_FOUND'",
        'Approval record not found for this booking.',
    ])
);

assertBookingApprovalContract(
    'Already-decided approval is rejected.',
    containsAll($service, [
        '$approval->getStatus() !== BookingApproval::PENDING',
        "'APPROVAL_ALREADY_DECIDED'",
    ])
);

assertBookingApprovalContract(
    'Only pending bookings may be decided.',
    containsAll($service, [
        '$booking->getStatus() !== BookingStatus::PENDING',
        "'BOOKING_APPROVAL_NOT_ALLOWED'",
    ])
);

assertBookingApprovalContract(
    'Booking status transition rules are enforced.',
    str_contains($service, 'BookingStatus::canTransition(')
);

/*
 * 21.10.3 — Authorization and supervisor assignment.
 */

assertBookingApprovalContract(
    'Approval policy is enforced by the service.',
    containsAll($service, [
        '$this->policyEngine->enforce(',
        '$this->approvalPolicy',
    ])
);

assertBookingApprovalContract(
    'Decision context uses the acting user ID.',
    str_contains($service, "'user_id' => \$userId")
);

assertBookingApprovalContract(
    'Decision context uses the stored supervisor assignment.',
    containsAll($service, [
        "'supervisor_id' => \$approval->getSupervisorId()",
        "'booking' => \$booking",
    ])
);

assertBookingApprovalContract(
    'Policy checks the acting user against the assigned supervisor.',
    containsAll($policy, [
        'private function isAssignedSupervisor(',
        '$context->attribute(',
        '$context->userId()',
    ])
);

assertBookingApprovalContract(
    'Policy requires a Booking model for supervisor decisions.',
    containsAll($policy, [
        '$booking = $context->attribute(\'booking\');',
        '!$booking instanceof Booking',
    ])
);

assertBookingApprovalContract(
    'Policy only permits decisions for pending bookings.',
    str_contains($policy, '$booking->getStatus() === \'pending\'')
);

assertBookingApprovalContract(
    'Supervisor approval requires the approval permission.',
    containsAll($policy, [
        "'approve' => \$this->canDecide(",
        'PermissionNames::APPROVALS_APPROVE',
    ])
);

assertBookingApprovalContract(
    'Supervisor rejection requires the rejection permission.',
    containsAll($policy, [
        "'reject' => \$this->canDecide(",
        'PermissionNames::APPROVALS_REJECT',
    ])
);

assertBookingApprovalContract(
    'Admin-wide queue access requires the admin role.',
    containsAll($policy, [
        'public function canViewAll(int $userId): bool',
        'RoleNames::ADMIN',
    ])
);

assertBookingApprovalContract(
    'Admin decision path is explicit.',
    containsAll($policy, [
        '$isAdmin',
        "['view', 'approve', 'reject']",
    ])
);

/*
 * 21.10.4 — Rejection reason and database writes.
 */

assertBookingApprovalContract(
    'Rejection without a reason returns a validation failure.',
    containsAll($service, [
        '$decision === BookingApproval::REJECTED',
        "'APPROVAL_COMMENT_REQUIRED'",
        'A rejection reason is required.',
    ])
);

assertBookingApprovalContract(
    'Approval record is updated through updateDecision().',
    containsAll($service, [
        '$this->approvalRepository->updateDecision($approval)',
        'Booking approval could not be updated.',
    ])
);

assertBookingApprovalContract(
    'Booking status is persisted through updateStatus().',
    containsAll($service, [
        '$this->bookingRepository->updateStatus(',
        '$newBookingStatus',
        'Booking status could not be updated.',
    ])
);

assertBookingApprovalContract(
    'Approval decision records the reviewer and comment.',
    containsAll($service, [
        '$approval->setStatus($decision)',
        '$approval->setComment($comment)',
        '$approval->setDecidedAt($decidedAt)',
    ])
);

assertBookingApprovalContract(
    'Booking status history records the actor and transition.',
    containsAll($service, [
        '$this->historyRepository->create(',
        'oldStatus: $oldBookingStatus',
        'newStatus: $newBookingStatus',
        'changedBy: $userId',
        'reason: $comment',
    ])
);

assertBookingApprovalContract(
    'Booking repository provides row-locking support.',
    str_contains($bookingRepository, 'findByIdForUpdate(')
);

assertBookingApprovalContract(
    'Approval repository provides row-locking support.',
    str_contains($approvalRepository, 'findByBookingIdForUpdate(')
);

assertBookingApprovalContract(
    'Approval repository provides decision persistence.',
    str_contains($approvalRepository, 'function updateDecision(')
);

assertBookingApprovalContract(
    'Booking repository provides status persistence.',
    str_contains($bookingRepository, 'function updateStatus(')
);

assertBookingApprovalContract(
    'History repository validates and persists status changes.',
    containsAll($historyRepository, [
        'function create(',
        "'booking_id' => \$bookingId",
        "'old_status' => \$oldStatus",
        "'new_status' => \$newStatus",
        "'changed_by' => \$changedBy",
    ])
);

/*
 * 21.10.5 — Status models and pending queue.
 */

assertBookingApprovalContract(
    'Approval model defines pending, approved, and rejected states.',
    containsAll($approvalModel, [
        'PENDING',
        'APPROVED',
        'REJECTED',
    ])
);

assertBookingApprovalContract(
    'Booking status defines confirmed and rejected states.',
    containsAll($bookingStatus, [
        'CONFIRMED',
        'REJECTED',
    ])
);

assertBookingApprovalContract(
    'Approval service exposes pendingQueue().',
    str_contains($service, 'function pendingQueue(')
);

assertBookingApprovalContract(
    'Pending queue enforces approval viewing authorization.',
    (bool) preg_match(
        '/function pendingQueue\([\s\S]*?\$this->policyEngine->enforce\(/',
        $service
    )
);

assertBookingApprovalContract(
    'Pending queue distinguishes admin-wide visibility.',
    containsAll($service, [
        '$this->approvalPolicy->canViewAll(',
        '$this->approvalRepository->findPendingQueue(',
    ])
);

assertBookingApprovalContract(
    'Repository filters for pending approval records.',
    str_contains(
        $approvalRepository,
        'ba.status = :approval_status'
    )
);

assertBookingApprovalContract(
    'Repository filters for pending bookings.',
    str_contains(
        $approvalRepository,
        'b.status = :booking_status'
    )
);

assertBookingApprovalContract(
    'Repository scopes supervisor queue to assigned records.',
    containsAll($approvalRepository, [
        'AND ba.supervisor_id = :supervisor_id',
        "\$parameters['supervisor_id'] = \$supervisorId",
    ])
);

assertBookingApprovalContract(
    'Repository limits queue page size.',
    str_contains(
        $approvalRepository,
        'Limit must be between 1 and 100.'
    )
);

assertBookingApprovalContract(
    'Repository rejects negative offsets.',
    str_contains(
        $approvalRepository,
        'Offset cannot be negative.'
    )
);

/*
 * 21.10.6 — Events and reloading persisted records.
 */

assertBookingApprovalContract(
    'Approval event is created after persisted records are reloaded.',
    (bool) preg_match(
        '/\$updatedBooking\s*=\s*\$this->bookingRepository\s*->findByIdForUpdate\(\$bookingId\)[\s\S]*?\$updatedApproval\s*=\s*\$this->approvalRepository\s*->findByBookingId\(\$bookingId\)[\s\S]*?new BookingApproved\(/',
        $service
    )
);

assertBookingApprovalContract(
    'Rejection event is created after persisted records are reloaded.',
    (bool) preg_match(
        '/\$updatedBooking\s*=\s*\$this->bookingRepository\s*->findByIdForUpdate\(\$bookingId\)[\s\S]*?\$updatedApproval\s*=\s*\$this->approvalRepository\s*->findByBookingId\(\$bookingId\)[\s\S]*?new BookingRejected\(/',
        $service
    )
);

assertBookingApprovalContract(
    'Both approval decision events are dispatched.',
    containsAll($service, [
        'new BookingApproved(',
        'new BookingRejected(',
    ])
);

assertBookingApprovalContract(
    'Critical event dispatch is implemented.',
    str_contains($service, 'dispatchCritical($event)')
);

assertBookingApprovalContract(
    'Non-critical event dispatch is scheduled after commit.',
    containsAll($service, [
        '$this->transaction->afterCommit(',
        'dispatchNonCritical($event)',
    ])
);

assertBookingApprovalContract(
    'Approval event is dispatched through the transaction helper.',
    containsAll($service, [
        'private function dispatchWithinTransaction(Event $event): void',
        '$this->dispatchWithinTransaction(',
    ])
);

echo "\n";

if ($failures > 0) {
    echo "Booking approval contract tests failed: {$failures}\n";
    exit(1);
}

echo "Booking approval contract tests passed.\n";