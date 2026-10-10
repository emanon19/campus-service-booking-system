<?php

declare(strict_types=1);

/**
 * Read-only integration tests for booking approval data integrity.
 *
 * Run from the project root:
 * php tests/BookingApprovalIntegrityTest.php
 */

$root = dirname(__DIR__, 2);
$envFile = $root . '/.env';

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");

        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '5432';
$database = getenv('DB_DATABASE') ?: getenv('DB_NAME') ?: 'campus_booking';
$username = getenv('DB_USERNAME') ?: getenv('DB_USER') ?: 'postgres';
$password = getenv('DB_PASSWORD') ?: '';

$passed = 0;
$failed = 0;

function check(bool $condition, string $message): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "PASS: {$message}" . PHP_EOL;
        return;
    }

    $failed++;
    echo "FAIL: {$message}" . PHP_EOL;
}

try {
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$database}",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Throwable $exception) {
    fwrite(STDERR, "Cannot connect to the database: {$exception->getMessage()}" . PHP_EOL);
    exit(2);
}

echo "Booking approval integrity tests" . PHP_EOL;
echo "Database: {$database}" . PHP_EOL . PHP_EOL;

// Approval records must reference existing bookings.
$stmt = $pdo->query(
    'SELECT COUNT(*)
     FROM booking_approvals ba
     LEFT JOIN bookings b ON b.id = ba.booking_id
     WHERE b.id IS NULL'
);
check((int) $stmt->fetchColumn() === 0, 'No approval records reference missing bookings.');

// Booking and approval statuses must be consistent.
// A cancelled booking may retain its historical approval decision.
$stmt = $pdo->query(
    "SELECT COUNT(*)
     FROM booking_approvals ba
     JOIN bookings b ON b.id = ba.booking_id
     WHERE NOT (
         (ba.status = 'pending' AND b.status = 'pending')
         OR (ba.status = 'approved' AND b.status = 'approved')
         OR (ba.status = 'rejected' AND b.status = 'rejected')
         OR (
             b.status = 'cancelled'
             AND ba.status IN ('approved', 'rejected')
         )
     )"
);

check(
    (int) $stmt->fetchColumn() === 0,
    'Booking and approval statuses are consistent with cancellation history.'
);

// Decisions must have timestamps.
$stmt = $pdo->query(
    "SELECT COUNT(*)
     FROM booking_approvals
     WHERE status IN ('approved', 'rejected')
       AND decided_at IS NULL"
);
check((int) $stmt->fetchColumn() === 0, 'Decided approvals have a decision timestamp.');

// Pending approvals must not already have a decision timestamp.
$stmt = $pdo->query(
    "SELECT COUNT(*)
     FROM booking_approvals
     WHERE status = 'pending'
       AND decided_at IS NOT NULL"
);
check((int) $stmt->fetchColumn() === 0, 'Pending approvals have no decision timestamp.');

// Every approval supervisor must be assigned to that resource.
$stmt = $pdo->query(
    'SELECT COUNT(*)
     FROM booking_approvals ba
     JOIN bookings b ON b.id = ba.booking_id
     WHERE NOT EXISTS (
         SELECT 1
         FROM resource_supervisors rs
         WHERE rs.resource_id = b.resource_id
           AND rs.supervisor_id = ba.supervisor_id
     )'
);
check((int) $stmt->fetchColumn() === 0, 'Approval supervisors are assigned to the relevant resources.');

// The unique constraint should prevent multiple approvals for one booking.
$stmt = $pdo->query(
    'SELECT COUNT(*)
     FROM (
         SELECT booking_id
         FROM booking_approvals
         GROUP BY booking_id
         HAVING COUNT(*) > 1
     ) duplicates'
);
check((int) $stmt->fetchColumn() === 0, 'Each booking has at most one approval record.');

// Report pending bookings requiring approval but lacking an approval record.
// This is a warning because older records may predate approval creation.
$stmt = $pdo->query(
    "SELECT COUNT(*)
     FROM bookings b
     JOIN resources r ON r.id = b.resource_id
     JOIN resource_types rt ON rt.id = r.resource_type_id
     LEFT JOIN booking_approvals ba ON ba.booking_id = b.id
     WHERE b.status = 'pending'
       AND rt.requires_approval = TRUE
       AND ba.id IS NULL"
);
$missingApprovals = (int) $stmt->fetchColumn();

if ($missingApprovals === 0) {
    check(true, 'No pending bookings requiring approval are missing approval records.');
} else {
    echo "WARN: {$missingApprovals} pending booking(s) requiring approval have no approval record."
        . PHP_EOL;
    echo "      Review these records; this test does not modify the database."
        . PHP_EOL;
}

echo PHP_EOL;
echo "Results: {$passed} passed, {$failed} failed." . PHP_EOL;

exit($failed === 0 ? 0 : 1);