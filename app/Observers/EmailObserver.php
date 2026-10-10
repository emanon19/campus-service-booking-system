<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\BookingApproved;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingRejected;
use App\Events\Event;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\EmailTemplateRenderer;
use App\Services\MailerInterface;
use App\Support\Config;
use App\Support\EmailMessage;
use App\Support\MailResult;
use Throwable;

final class EmailObserver implements Observer
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly MailerInterface $mailer,
        private readonly EmailTemplateRenderer $templateRenderer,
    ) {
    }

    public function handle(Event $event): void
    {
        try {
            $definition = $this->resolveEmailDefinition($event);

            if ($definition === null) {
                return;
            }

            $payload = $event->payload();
            $booking = $payload['booking'] ?? null;

            if (!is_array($booking)) {
                $this->logSkipped('INVALID_BOOKING_PAYLOAD', $event::class);
                return;
            }

            $userId = filter_var(
                $booking['user_id'] ?? null,
                FILTER_VALIDATE_INT,
            );

            if (!is_int($userId) || $userId <= 0) {
                $this->logSkipped('INVALID_USER_ID', $event::class);
                return;
            }

            $bookingId = filter_var(
                $booking['id'] ?? $payload['booking_id'] ?? null,
                FILTER_VALIDATE_INT,
            );

            if (!is_int($bookingId) || $bookingId <= 0) {
                $this->logSkipped('INVALID_BOOKING_ID', $event::class);
                return;
            }

            $user = $this->userRepository->findById($userId);

            if ($user === null || !$user->isActive()) {
                return;
            }

            $email = trim($user->getEmail());

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $this->logSkipped('INVALID_RECIPIENT', $event::class);
                return;
            }

            $data = $this->buildTemplateData(
                $booking,
                $user,
                $payload,
                $bookingId,
            );

            $htmlBody = $this->templateRenderer->render(
                sprintf('booking/%s.html.php', $definition['template']),
                $data,
            );

            $textBody = $this->templateRenderer->render(
                sprintf('booking/%s.txt.php', $definition['template']),
                $data,
            );

            $message = new EmailMessage(
                recipientEmail: $email,
                subject: $definition['subject'],
                emailType: $definition['type'],
                htmlBody: $htmlBody,
                textBody: $textBody,
                userId: $userId,
                idempotencyKey: sprintf(
                    '%s:%d',
                    $definition['type'],
                    $bookingId,
                ),
            );

            $result = $this->mailer->send($message);

            if (!$result->isSuccessful()) {
                $this->logDeliveryFailure(
                    $definition['type'],
                    $bookingId,
                    $result,
                );
            }
        } catch (Throwable $exception) {
            error_log(sprintf(
                '[email] observer_error event=%s exception=%s',
                $event::class,
                $exception::class,
            ));
        }
    }

    /**
     * @return array{template: string, type: string, subject: string}|null
     */
    private function resolveEmailDefinition(Event $event): ?array
    {
        return match ($event::class) {
            BookingCreated::class => [
                'template' => 'created',
                'type' => 'booking.created',
                'subject' => 'Booking request received',
            ],
            BookingApproved::class => [
                'template' => 'approved',
                'type' => 'booking.approved',
                'subject' => 'Booking approved',
            ],
            BookingRejected::class => [
                'template' => 'rejected',
                'type' => 'booking.rejected',
                'subject' => 'Booking rejected',
            ],
            BookingCancelled::class => [
                'template' => 'cancelled',
                'type' => 'booking.cancelled',
                'subject' => 'Booking cancelled',
            ],
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $booking
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function buildTemplateData(
        array $booking,
        User $user,
        array $payload,
        int $bookingId,
    ): array {
        $approval = is_array($payload['approval'] ?? null)
            ? $payload['approval']
            : [];

        $reason = $approval['reason']
            ?? $approval['rejection_reason']
            ?? $approval['comments']
            ?? $payload['reason']
            ?? '';

        return [
            'recipientName' => $user->getFullName(),
            'bookingReference' => sprintf('BK-%d', $bookingId),
            'resourceName' => sprintf(
                'Resource #%d',
                (int) ($booking['resource_id'] ?? 0),
            ),
            'bookingDate' => sprintf(
                'Time slot #%d',
                (int) ($booking['time_slot_id'] ?? 0),
            ),
            'startTime' => '',
            'endTime' => '',
            'reason' => is_scalar($reason) ? (string) $reason : '',
            'appUrl' => rtrim(Config::string('app.url'), '/'),
        ];
    }

    private function logSkipped(string $code, string $eventClass): void
    {
        error_log(sprintf(
            '[email] skipped code=%s event=%s',
            $code,
            $eventClass,
        ));
    }

    private function logDeliveryFailure(
        string $emailType,
        int $bookingId,
        MailResult $result,
    ): void {
        error_log(sprintf(
            '[email] delivery_failed type=%s booking_id=%d code=%s retryable=%s',
            $emailType,
            $bookingId,
            $result->errorCode ?? 'UNKNOWN',
            $result->retryable ? 'yes' : 'no',
        ));
    }
}