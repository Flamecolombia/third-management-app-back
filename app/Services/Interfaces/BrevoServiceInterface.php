<?php

namespace App\Services\Interfaces;

interface BrevoServiceInterface
{
    public function send(
        string $recipient,
        string $subject,
        array $data,
        string $bladeView
    ): ?string;

    public function sendBatch(
        array $recipients,
        string $subject,
        string $bladeView
    ): array;
}