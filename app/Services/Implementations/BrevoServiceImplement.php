<?php

namespace App\Services\Implementations;

use App\Services\Interfaces\BrevoServiceInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
use RuntimeException;

class BrevoServiceImplement implements BrevoServiceInterface
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Envío individual.
     */
    public function send(
        string $recipient,
        string $subject,
        array $data,
        string $bladeView
    ): ?string {

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        try {

            $html = view($bladeView, $data)->render();

            $response = $this->sendRequest([
                'sender' => $this->getSender(),
                'to' => [
                    ['email' => $recipient],
                ],
                'subject' => $subject,
                'htmlContent' => $html,
            ]);

            if (!$response->successful()) {
                Log::error('Brevo individual email error', [
                    'recipient' => $recipient,
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                return null;
            }

            return $response->json('messageId') ?: null;

        } catch (Throwable $e) {

            Log::error('Brevo individual email exception', [
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Envío por lotes.
     *
     * @return array{
     *     sent: array,
     *     failed: array
     * }
     */
    public function sendBatch(
        array $recipients,
        string $subject,
        string $bladeView
    ): array {

        $result = [
            'sent' => [],
            'failed' => [],
        ];

        $preparedRecipients = [];

        /**
         * Validar destinatarios y renderizar las vistas.
         */
        foreach ($recipients as $recipientData) {

            $email = is_array($recipientData)
                ? ($recipientData['email'] ?? null)
                : null;

            if (
                !is_string($email) ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                $result['failed'][] = [
                    'email' => $email,
                    'reason' => 'Invalid email address',
                ];

                continue;
            }

            $data = is_array($recipientData['data'] ?? null)
                ? $recipientData['data']
                : [];

            try {

                $html = view($bladeView, $data)->render();

                $preparedRecipients[] = [
                    'email' => $email,
                    'html' => $html,
                ];

            } catch (Throwable $e) {

                Log::error('Brevo batch view rendering error', [
                    'recipient' => $email,
                    'error' => $e->getMessage(),
                ]);

                $result['failed'][] = [
                    'email' => $email,
                    'reason' => 'View rendering failed',
                ];
            }
        }

        /**
         * Brevo admite hasta 2000 destinatarios
         * por petición y hasta 99 por messageVersion.
         *
         * Aquí enviamos un destinatario por versión.
         */
        foreach (array_chunk($preparedRecipients, 2000) as $chunk) {

            $messageVersions = [];

            foreach ($chunk as $recipient) {

                $messageVersions[] = [
                    'to' => [
                        ['email' => $recipient['email']],
                    ],
                    'htmlContent' => $recipient['html'],
                ];
            }

            try {

                $payload = [
                    'sender' => $this->getSender(),
                    'subject' => $subject,

                    // Contenido global requerido para
                    // permitir sobrescribir htmlContent
                    // en cada messageVersion.
                    'htmlContent' => $chunk[0]['html'],

                    'messageVersions' => $messageVersions,
                ];

                $response = $this->sendRequest($payload);

                if (!$response->successful()) {

                    Log::error('Brevo batch email error', [
                        'status' => $response->status(),
                        'response' => $response->json(),
                    ]);

                    foreach ($chunk as $recipient) {
                        $result['failed'][] = [
                            'email' => $recipient['email'],
                            'reason' => 'Brevo API error',
                        ];
                    }

                    continue;
                }

                $messageIds = $response->json('messageIds', []);

                foreach ($chunk as $index => $recipient) {

                    $messageId = $messageIds[$index] ?? null;

                    if ($messageId) {

                        $result['sent'][] = [
                            'email' => $recipient['email'],
                            'messageId' => $messageId,
                        ];

                    } else {

                        $result['failed'][] = [
                            'email' => $recipient['email'],
                            'reason' => 'Message ID not returned by Brevo',
                        ];
                    }
                }

            } catch (Throwable $e) {

                Log::error('Brevo batch email exception', [
                    'error' => $e->getMessage(),
                ]);

                foreach ($chunk as $recipient) {
                    $result['failed'][] = [
                        'email' => $recipient['email'],
                        'reason' => 'Request exception',
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * Ejecutar petición HTTP.
     */
    private function sendRequest(array $payload): Response
    {
        $apiKey = config('services.brevo.api_key');

        if (!$apiKey) {
            throw new RuntimeException(
                'Brevo API key not configured.'
            );
        }

        return Http::asJson()
            ->withHeaders([
                'api-key' => $apiKey,
            ])
            ->acceptJson()
            ->timeout(30)
            ->withOptions([
                // Forzar IPv4: Brevo tiene autorizada la IPv4 del servidor,
                // pero la petición podía salir por IPv6 y ser rechazada (401).
                'force_ip_resolve' => 'v4',
            ])
            ->post(self::ENDPOINT, $payload);
    }

    /**
     * Obtener información del remitente.
     */
    private function getSender(): array
    {
        $sender = [
            'email' => config('services.brevo.sender_email'),
        ];

        $name = config('services.brevo.sender_name');

        if ($name) {
            $sender['name'] = $name;
        }

        return $sender;
    }
}
