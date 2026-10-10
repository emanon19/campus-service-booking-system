<?php

declare(strict_types=1);

$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8',
);

$recipientName = trim((string) ($recipientName ?? ''));
$bookingReference = (string) ($bookingReference ?? '');
$resourceName = (string) ($resourceName ?? 'Campus resource');
$bookingDate = (string) ($bookingDate ?? '');
$startTime = (string) ($startTime ?? '');
$endTime = (string) ($endTime ?? '');
$appUrl = (string) ($appUrl ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking approved</title>
</head>
<body>
    <h2>Booking approved</h2>

    <p>Hello <?= $escape($recipientName !== '' ? $recipientName : 'Student') ?>,</p>

    <p>Your booking request has been approved.</p>

    <h3>Booking details</h3>
    <ul>
        <li><strong>Reference:</strong> <?= $escape($bookingReference) ?></li>
        <li><strong>Resource:</strong> <?= $escape($resourceName) ?></li>
        <li><strong>Date:</strong> <?= $escape($bookingDate) ?></li>
        <li><strong>Start time:</strong> <?= $escape($startTime) ?></li>
        <li><strong>End time:</strong> <?= $escape($endTime) ?></li>
    </ul>

    <?php if ($appUrl !== ''): ?>
        <p><a href="<?= $escape($appUrl) ?>">View booking</a></p>
    <?php endif; ?>

    <p>Please arrive on time and follow the resource usage rules.</p>
    <p>Regards,<br>Campus Service Booking System</p>
</body>
</html>