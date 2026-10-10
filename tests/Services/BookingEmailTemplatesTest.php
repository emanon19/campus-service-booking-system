<?php

declare(strict_types=1);

use App\Services\EmailTemplateRenderer;

require_once dirname(__DIR__) . '/bootstrap.php';

function expectBookingEmailTemplate(
    bool $condition,
    string $message,
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$renderer = new EmailTemplateRenderer();

$events = ['created', 'approved', 'rejected', 'cancelled'];

$data = [
    'recipientName' => 'Student <One>',
    'bookingReference' => 'BK-2026-0042',
    'resourceName' => 'Study Room A',
    'bookingDate' => '2026-10-12',
    'startTime' => '09:00',
    'endTime' => '10:00',
    'reason' => 'Schedule changed.',
    'appUrl' => 'https://example.com/bookings',
];

foreach ($events as $event) {
    $html = $renderer->render(
        "booking/{$event}.html.php",
        $data,
    );

    $text = $renderer->render(
        "booking/{$event}.txt.php",
        $data,
    );

    expectBookingEmailTemplate(
        trim($html) !== '',
        sprintf('%s HTML template must not be empty.', $event),
    );

    expectBookingEmailTemplate(
        trim($text) !== '',
        sprintf('%s text template must not be empty.', $event),
    );

    expectBookingEmailTemplate(
        str_contains($html, 'BK-2026-0042'),
        sprintf('%s HTML template must include the booking reference.', $event),
    );

    expectBookingEmailTemplate(
        str_contains($text, 'BK-2026-0042'),
        sprintf('%s text template must include the booking reference.', $event),
    );

    expectBookingEmailTemplate(
        str_contains($html, 'Student &lt;One&gt;'),
        sprintf('%s HTML template must escape dynamic HTML values.', $event),
    );
}

$pathTraversalRejected = false;

try {
    $renderer->render('../outside.html.php', $data);
} catch (InvalidArgumentException) {
    $pathTraversalRejected = true;
}

expectBookingEmailTemplate(
    $pathTraversalRejected,
    'Template path traversal must be rejected.',
);

echo "PASS: All four booking email HTML templates render.\n";
echo "PASS: All four booking email text templates render.\n";
echo "PASS: Dynamic HTML values are escaped.\n";
echo "PASS: Template path traversal is rejected.\n";