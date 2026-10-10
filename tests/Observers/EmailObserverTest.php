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

require_once dirname(__DIR__) . '/bootstrap.php';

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
                'Simulated delivery failure.',
            );
        }

        return MailResult::success('test-message-id');
    }
}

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

try {
    $observer->handle($event);
} catch (Throwable $exception) {
    throw new RuntimeException(
        'Email delivery failures must not escape the observer.',
        previous: $exception,
    );
}

expectEmailObserver(
    count($mailer->messages) === 2,
    'The observer must handle a failed delivery without throwing.',
);

echo "PASS: Booking-created event sends an email.\n";
echo "PASS: Recipient and email metadata are correct.\n";
echo "PASS: Delivery failure does not escape the observer.\n";