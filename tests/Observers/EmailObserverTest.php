<?php

declare(strict_types=1);

use App\Events\BookingCreated;
use App\Models\Booking;
use App\Models\User;
use App\Observers\EmailObserver;
use App\Repositories\UserRepository;
use App\Services\EmailTemplateRenderer;
use App\Services\MailerInterface;
use App\Support\EmailMessage;
use App\Support\MailResult;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

function expectEmailObserver(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

final class EmailObserverTestUserRepository extends UserRepository
{
    public function __construct(
        private readonly User $testUser,
    ) {
    }

    public function findById(int $id): ?User
    {
        return $id === 1 ? $this->testUser : null;
    }
}

final class EmailObserverTestMailer implements MailerInterface
{
    /** @var list<EmailMessage> */
    public array $messages = [];

    public bool $shouldFail = false;

    public function send(EmailMessage $message): MailResult
    {
        $this->messages[] = $message;

        if ($this->shouldFail) {
            return MailResult::failure(
                'TEST_FAILURE',
                'SMTP password=secret-value; recipient=private@example.com',
                true,
            );
        }

        return MailResult::success('test-message-id');
    }
}

$logPath = tempnam(sys_get_temp_dir(), 'email-observer-test-');

if ($logPath === false) {
    throw new RuntimeException('Could not create a temporary log file.');
}

$previousErrorLog = ini_get('error_log');

try {
    ini_set('error_log', $logPath);

    $user = new User(
        id: 1,
        username: 'student',
        email: 'student@example.com',
        passwordHash: 'test-hash',
        fullName: 'Test Student',
        phone: null,
        isActive: true,
        createdAt: '',
        updatedAt: '',
    );

    $userRepository = new EmailObserverTestUserRepository($user);
    $mailer = new EmailObserverTestMailer();

    $observer = new EmailObserver(
        $userRepository,
        $mailer,
        new EmailTemplateRenderer(),
    );

    $event = new BookingCreated(
        new Booking(
            id: 42,
            userId: 1,
            resourceId: 5,
            timeSlotId: 7,
            purpose: 'Study',
        ),
        actorId: 1,
    );

    $observer->handle($event);

    expectEmailObserver(
        count($mailer->messages) === 1,
        'Booking creation must send one email.',
    );

    $message = $mailer->messages[0];

    expectEmailObserver(
        $message->recipientEmail === 'student@example.com',
        'Email must be sent to the booking owner.',
    );

    expectEmailObserver(
        $message->emailType === 'booking.created',
        'Email type must identify the booking event.',
    );

    expectEmailObserver(
        $message->idempotencyKey === 'booking.created:42',
        'Email must carry a stable idempotency key.',
    );

    $mailer->shouldFail = true;
    $observer->handle($event);

    expectEmailObserver(
        count($mailer->messages) === 2,
        'A failed delivery must not escape the observer.',
    );

    $logContents = file_get_contents($logPath);

    expectEmailObserver(
        is_string($logContents)
            && str_contains($logContents, 'delivery_failed')
            && str_contains($logContents, 'booking_id=42')
            && str_contains($logContents, 'TEST_FAILURE'),
        'Delivery failure must be logged with safe diagnostic metadata.',
    );

    expectEmailObserver(
        !str_contains($logContents, 'secret-value')
            && !str_contains($logContents, 'private@example.com'),
        'Logs must not expose SMTP credentials or recipient addresses.',
    );

    echo "PASS: Booking-created event sends an email.\n";
    echo "PASS: Recipient and email metadata are correct.\n";
    echo "PASS: Delivery failure does not escape the observer.\n";
    echo "PASS: Failure logs exclude sensitive transport details.\n";
} finally {
    if ($previousErrorLog !== false) {
        ini_set('error_log', $previousErrorLog);
    }

    if (is_file($logPath)) {
        unlink($logPath);
    }
}