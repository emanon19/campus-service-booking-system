<?php

declare(strict_types=1);

$recipientName = trim((string) ($recipientName ?? ''));
$reason = trim((string) ($reason ?? ''));
?>
Booking rejected

Hello <?= $recipientName !== '' ? $recipientName : 'Student' ?>,

Unfortunately, your booking request has been rejected.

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
You may review the reason and submit another request if appropriate.

Regards,
Campus Service Booking System