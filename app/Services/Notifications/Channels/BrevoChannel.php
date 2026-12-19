<?php

namespace App\Services\Notifications\Channels;

use Illuminate\Support\Facades\Http;
use Throwable;

class BrevoChannel
{
    public function send(string $to, string $subject, string $html, ?string &$error = null): bool
    {
        $apiKey = trim((string) env('BREVO_API_KEY', ''));
        if ($apiKey === '') {
            $error = 'BREVO_API_KEY not configured in .env';

            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'api-key' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(10)->post('https://api.brevo.com/v3/smtp/email', [
                'sender' => [
                    'name' => env('MAIL_FROM_NAME', 'Medquest Legal Alert (LAC)'),
                    'email' => env('MAIL_FROM_ADDRESS', 'noreply@medquest.co.id'),
                ],
                'to' => [['email' => $to]],
                'subject' => $subject,
                'htmlContent' => $html,
            ]);

            $decoded = $response->json();
            if (is_array($decoded) && ! empty($decoded['messageId'])) {
                return true;
            }

            $error = is_array($decoded) && ! empty($decoded['message'])
                ? (string) $decoded['message']
                : 'Brevo API error';

            return false;
        } catch (Throwable) {
            $error = 'Failed to connect to Brevo API.';

            return false;
        }
    }
}
