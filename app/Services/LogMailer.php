<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\EmailMessage;
use App\Support\MailResult;

final class LogMailer implements MailerInterface
{
    public function send(EmailMessage $message): MailResult
    {
        $maskedRecipient = $this->maskEmail($message->recipientEmail);

        error_log(sprintf(
            '[mail:log-mode] type=%s recipient=%s',
            $message->emailType,
            $maskedRecipient,
        ));

        return MailResult::success('log-mode');
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = explode('@', $email, 2);

        $visiblePrefix = substr($localPart, 0, 1);

        return $visiblePrefix . '***@' . $domain;
    }
}