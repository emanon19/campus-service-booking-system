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
            $emailDefinition = $this->resolveEmailDefinition($event);

            if ($emailDefinition === null) {
                return;
            }

            $payload = $event->payload();
            $booking = $payload['booking'] ?? null;

            if (!is_array($booking)) {
                error_log(sprintf(
                    'Booking email skipped: invalid payload for event=%s.',
                    $event::class,
                ));
                return;
            }

            $userId = filter_var(
                $booking['user_id'] ?? null,
                FILTER_VALIDATE_INT,
            );

            if ($userId === false || $userId === null || $userId <= 0) {
                error_log(sprintf(
                    'Booking email skipped: invalid user ID for event=%s.',
                    $event::class,
                ));
                return;
            }

            $user = $this->userRepository->findById($userId);

            if ($user === null || !$user->isActive()) {
                return;
            }

            $email = trim($user->getEmail());

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                error_log(sprintf(
                    'Booking email skipped: invalid recipient for user_id=%d.',
                    $userId,
                ));
                return;
            }

            $bookingId = filter_var(
                $booking['id'] ?? $payload['booking_id'] ?? null,
                FILTER_VALIDATE_INT,
            );

            if ($bookingId === false || $bookingId === null || $bookingId <= 0) {
                error_log(sprintf(
                    'Booking email skipped: invalid booking ID for event=%s.',
                    $event::class,
                ));
                return;
            }

            $data = $this->buildTemplateData(
                $booking,
                $user,
                $payload,
                $bookingId,
            );

            $htmlBody = $this->templateRenderer->render(
                sprintf('booking/%s.html.php', $emailDefinition['template']),
                $data,
            );

            $textBody = $this->templateRenderer->render(
                sprintf('booking/%s.txt.php', $emailDefinition['template']),
                $data,
            );

            $message = new EmailMessage(
                recipientEmail: $email,
                subject: $emailDefinition['subject'],
                emailType: $emailDefinition['type'],
                htmlBody: $htmlBody,
                textBody: $textBody,
                userId: $userId,
                idempotencyKey: sprintf(
                    '%s:%d',
                    $emailDefinition['type'],
                    $bookingId,
                ),
            );

            $result = $this->mailer->send($message);

            if (!$result->isSuccessful()) {
                $this->logDeliveryFailure(
                    $emailDefinition['type'],
                    $bookingId,
                    $result,
                );
            }
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Booking email observer failed: event=%s exception=%s message=%s',
                $event::class,
                $exception::class,
                $exception->getMessage(),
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

    private function logDeliveryFailure(
        string $emailType,
        int $bookingId,
        MailResult $result,
    ): void {
        error_log(sprintf(
            'Booking email delivery failed: type=%s booking_id=%d code=%s retryable=%s message=%s',
            $emailType,
            $bookingId,
            $result->errorCode ?? 'UNKNOWN',
            $result->retryable ? 'yes' : 'no',
            $result->errorMessage ?? 'No error details provided.',
        ));
    }
}