<?php

declare(strict_types=1);

$recipientName = trim((string) ($recipientName ?? ''));
$reason = trim((string) ($reason ?? ''));
?>
Booking cancelled

Hello <?= $recipientName !== '' ? $recipientName : 'Student' ?>,

Your booking has been cancelled.

Booking details
Reference: <?= (string) ($bookingReference ?? '') ?>

Resource: <?= (string) ($resourceName ?? 'Campus resource') ?>

Date: <?= (string) ($bookingDate ?? '') ?>

Start time: <?= (string) ($startTime ?? '') ?>

End time: <?= (string) ($endTime ?? '') ?>


<?php if ($reason !== ''): ?>
Reason:
<?= $reason ?>


<?php endif; ?>
<?php if (trim((string) ($appUrl ?? '')) !== ''): ?>
Open Campus Booking System: <?= (string) $appUrl ?>


<?php endif; ?>
If you did not expect this cancellation, please contact the relevant supervisor or administrator.

Regards,
Campus Service Booking System