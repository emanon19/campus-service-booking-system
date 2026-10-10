<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\EmailMessage;
use App\Support\MailResult;

interface MailerInterface
{
    /**
     * Send an email message.
     *
     * Implementations must return a failure result for expected delivery
     * failures rather than allowing them to reverse committed business work.
     */
    public function send(EmailMessage $message): MailResult;
}