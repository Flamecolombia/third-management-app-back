<?php

namespace App\Traits;

use App\Services\Interfaces\BrevoServiceInterface;

trait SendEmail
{
    /**
     * Envío individual.
     */
    protected function sendCustomHtmlEmail(
        string $recipient,
        string $subject,
        array $data,
        string $bladeView
    ): ?string {

        return app(BrevoServiceInterface::class)->send(
            recipient: $recipient,
            subject: $subject,
            data: $data,
            bladeView: $bladeView
        );
    }

    protected function sendCustomHtmlEmails(
        array $recipients,
        string $subject,
        string $bladeView
    ): array {

        return app(BrevoServiceInterface::class)->sendBatch(
            recipients: $recipients,
            subject: $subject,
            bladeView: $bladeView
        );
    }
}