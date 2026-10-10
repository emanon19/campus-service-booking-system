<?php

declare(strict_types=1);

$recipientName = trim((string) ($recipientName ?? ''));
?>
Booking approved

Hello <?= $recipientName !== '' ? $recipientName : 'Student' ?>,

Your booking request has been approved.

Booking details
Reference: <?= (string) ($bookingReference ?? '') ?>

Resource: <?= (string) ($resourceName ?? 'Campus resource') ?>

Date: <?= (string) ($bookingDate ?? '') ?>

Start time: <?= (string) ($startTime ?? '') ?>

End time: <?= (string) ($endTime ?? '') ?>


<?php if (trim((string) ($appUrl ?? '')) !== ''): ?>
View booking: <?= (string) $appUrl ?>


<?php endif; ?>
Please arrive on time and follow the resource usage rules.

Regards,
Campus Service Booking System