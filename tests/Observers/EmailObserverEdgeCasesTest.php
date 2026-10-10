<?php

declare(strict_types=1);

use App\Events\BookingCreated;
use App\Events\Event;
use App\Models\Booking;
use App\Models\User;
use App\Observers\EmailObserver;
use App\Repositories\UserRepository;
use App\Services\EmailTemplateRenderer;
use App\Services\MailerInterface;
use App\Support\EmailMessage;
use App\Support\MailResult;

require_once dirname(__DIR__) . '/bootstrap.php';

function expectEmailEdgeCase(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

final class EmailEdgeCaseUserRepository extends UserRepository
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

final class EmailEdgeCaseMailer implements MailerInterface
{
    public int $sendCount = 0;

    public bool $throwException = false;

    public function send(EmailMessage $message): MailResult
    {
        $this->sendCount++;

        if ($this->throwException) {
            throw new RuntimeException('Simulated mailer exception.');
        }

        return MailResult::success('edge-case-test');
    }
}

function createEmailEdgeCaseObserver(
    User $user,
    EmailEdgeCaseMailer $mailer,
): EmailObserver {
    return new EmailObserver(
        new EmailEdgeCaseUserRepository($user),
        $mailer,
        new EmailTemplateRenderer(),
    );
}

$bookingEvent = new BookingCreated(
    new Booking(
        id: 91,
        userId: 1,
        resourceId: 5,
        timeSlotId: 7,
        purpose: 'Regression test',
    ),
    actorId: 1,
);

$inactiveUser = new User(
    id: 1,
    username: 'inactive-student',
    email: 'inactive@example.com',
    passwordHash: 'test-hash',
    fullName: 'Inactive Student',
    phone: null,
    isActive: false,
    createdAt: '',
    updatedAt: '',
);

$inactiveMailer = new EmailEdgeCaseMailer();

createEmailEdgeCaseObserver(
    $inactiveUser,
    $inactiveMailer,
)->handle($bookingEvent);

expectEmailEdgeCase(
    $inactiveMailer->sendCount === 0,
    'Inactive users must not receive booking emails.',
);

echo "PASS: Inactive users do not receive booking emails.\n";

$activeUser = new User(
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

$unsupportedEvent = new class implements Event {
    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [];
    }
};

$unsupportedMailer = new EmailEdgeCaseMailer();

createEmailEdgeCaseObserver(
    $activeUser,
    $unsupportedMailer,
)->handle($unsupportedEvent);

expectEmailEdgeCase(
    $unsupportedMailer->sendCount === 0,
    'Unsupported events must not trigger email delivery.',
);

echo "PASS: Unsupported events are ignored.\n";

$throwingMailer = new EmailEdgeCaseMailer();
$throwingMailer->throwException = true;

$observer = createEmailEdgeCaseObserver(
    $activeUser,
    $throwingMailer,
);

try {
    $observer->handle($bookingEvent);
} catch (Throwable $exception) {
    throw new RuntimeException(
        'Mailer exceptions must not escape the email observer.',
        previous: $exception,
    );
}

expectEmailEdgeCase(
    $throwingMailer->sendCount === 1,
    'The observer must attempt delivery for an active user.',
);

echo "PASS: Unexpected mailer exceptions do not escape the observer.\n";