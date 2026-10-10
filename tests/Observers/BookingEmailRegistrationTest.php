<?php

declare(strict_types=1);


require_once dirname(__DIR__) . '/bootstrap.php';

function expectBookingEmailRegistration(
    bool $condition,
    string $message,
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$projectRoot = dirname(__DIR__, 2);
$indexPath = $projectRoot . '/public/index.php';

$indexContents = file_get_contents($indexPath);

expectBookingEmailRegistration(
    is_string($indexContents),
    'Could not read public/index.php.',
);

$events = [
    'BookingCreated' => 'created',
    'BookingApproved' => 'approved',
    'BookingRejected' => 'rejected',
    'BookingCancelled' => 'cancelled',
];

foreach ($events as $eventClass => $template) {
    $registrationPattern = sprintf(
        '/->listen\s*\(\s*%s::class\s*,\s*\$emailObserver\s*\)/',
        preg_quote($eventClass, '/'),
    );

    expectBookingEmailRegistration(
        preg_match($registrationPattern, $indexContents) === 1,
        sprintf('%s must be registered with EmailObserver.', $eventClass),
    );

    foreach (['html', 'txt'] as $format) {
        $templatePath = sprintf(
            '%s/resources/views/emails/booking/%s.%s.php',
            $projectRoot,
            $template,
            $format,
        );

        expectBookingEmailRegistration(
            is_file($templatePath),
            sprintf(
                'Missing %s email template: %s.',
                $eventClass,
                basename($templatePath),
            ),
        );

        expectBookingEmailRegistration(
            filesize($templatePath) > 0,
            sprintf('Email template must not be empty: %s.', $templatePath),
        );
    }

    echo sprintf(
        "PASS: %s registration and HTML/text templates.\n",
        $eventClass,
    );
}

expectBookingEmailRegistration(
    str_contains($indexContents, 'MailerFactory::create')
        && str_contains($indexContents, 'new EmailTemplateRenderer()'),
    'Email transport and template renderer must be initialized.',
);

echo "PASS: Email observer integration is configured.\n";