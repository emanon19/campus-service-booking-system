<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\EmailMessage;
use App\Support\MailResult;
use InvalidArgumentException;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class SmtpMailer implements MailerInterface
{
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $encryption;
    private string $fromAddress;
    private string $fromName;
    private int $timeout;

    /**
     * @param array<string, mixed> $config Mail transport configuration.
     */
    public function __construct(array $config)
    {
        $this->host = trim((string) ($config['host'] ?? ''));
        $this->port = (int) ($config['port'] ?? 587);
        $this->username = (string) ($config['username'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->encryption = strtolower(
            trim((string) ($config['encryption'] ?? 'tls'))
        );
        $this->fromAddress = trim(
            (string) ($config['from']['address'] ?? '')
        );
        $this->fromName = trim(
            (string) ($config['from']['name'] ?? 'Campus Service Booking System')
        );
        $this->timeout = max(1, (int) ($config['timeout'] ?? 10));

        $this->validateConfiguration();
    }

    public function send(EmailMessage $message): MailResult
    {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $this->host;
            $mailer->Port = $this->port;
            $mailer->Timeout = $this->timeout;
            $mailer->SMTPDebug = 0;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;

            if ($this->username !== '') {
                $mailer->SMTPAuth = true;
                $mailer->Username = $this->username;
                $mailer->Password = $this->password;
            } else {
                $mailer->SMTPAuth = false;
            }

            $mailer->SMTPSecure = match ($this->encryption) {
                'tls' => PHPMailer::ENCRYPTION_STARTTLS,
                'ssl' => PHPMailer::ENCRYPTION_SMTPS,
                '' => '',
                default => throw new InvalidArgumentException(
                    'Unsupported SMTP encryption mode.'
                ),
            };

            $mailer->setFrom($this->fromAddress, $this->fromName);
            $mailer->addAddress($message->recipientEmail);
            $mailer->Subject = $message->subject;
            $mailer->isHTML(true);
            $mailer->Body = $message->htmlBody;
            $mailer->AltBody = $message->textBody;

            if (!$mailer->send()) {
                return MailResult::failure(
                    'SMTP_SEND_FAILED',
                    'The SMTP transport did not confirm email delivery.',
                    true,
                );
            }

            return MailResult::success(
                $mailer->getLastMessageID() ?: null
            );
        } catch (Throwable $exception) {
            $errorMessage = trim($mailer->ErrorInfo);

            if ($errorMessage === '') {
                $errorMessage = $exception->getMessage();
            }

            return MailResult::failure(
                'SMTP_SEND_FAILED',
                $errorMessage,
                $this->isRetryableFailure($errorMessage),
            );
        }
    }

    private function validateConfiguration(): void
    {
        if ($this->host === '') {
            throw new InvalidArgumentException(
                'SMTP host is required when SMTP delivery is enabled.'
            );
        }

        if ($this->port < 1 || $this->port > 65535) {
            throw new InvalidArgumentException(
                'SMTP port must be between 1 and 65535.'
            );
        }

        if (!in_array($this->encryption, ['tls', 'ssl', ''], true)) {
            throw new InvalidArgumentException(
                'SMTP encryption must be tls, ssl, or empty.'
            );
        }

        if (
            filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidArgumentException(
                'A valid sender email address is required for SMTP delivery.'
            );
        }

        if (($this->username === '') !== ($this->password === '')) {
            throw new InvalidArgumentException(
                'SMTP username and password must either both be set or both be empty.'
            );
        }
    }

    private function isRetryableFailure(string $message): bool
    {
        return preg_match(
            '/temporary|timed?\s*out|timeout|could not connect|connection|network|try again|server busy/i',
            $message,
        ) === 1;
    }
}