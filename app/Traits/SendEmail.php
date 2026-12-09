<?php

namespace App\Traits;

use App\Mail\SendEmail as MailSendEmail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

trait SendEmail
{
    protected function sendCustomHtmlEmail(
        string $recipient,
        string $subject,
        array $data,
        string $bladeView
    ): ?string {

        try {

            if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                return null;
            }
            $sentMessage = Mail::to($recipient)->send(
                new MailSendEmail($subject, $data, $bladeView)
            );
            $messageId = $sentMessage?->getMessageId();
            Log::info('entro');
            return true;
        } catch (\Throwable $e) {
            Log::info($e);
            return false;
        }
    }
}
