<?php

declare(strict_types=1);

$recipientName = trim((string) ($recipientName ?? ''));
?>
Booking request received

Hello <?= $recipientName !== '' ? $recipientName : 'Student' ?>,

Your booking request has been submitted successfully and is awaiting any required approval.

Booking details
Reference: <?= (string) ($bookingReference ?? '') ?>

Resource: <?= (string) ($resourceName ?? 'Campus resource') ?>

Date: <?= (string) ($bookingDate ?? '') ?>

Start time: <?= (string) ($startTime ?? '') ?>

End time: <?= (string) ($endTime ?? '') ?>


<?php if (trim((string) ($appUrl ?? '')) !== ''): ?>
Open Campus Booking System: <?= (string) $appUrl ?>


<?php endif; ?>
You will receive another notification if the booking status changes.

Regards,
Campus Service Booking System