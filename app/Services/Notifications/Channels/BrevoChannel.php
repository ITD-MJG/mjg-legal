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
            $error = 'BREVO_API_KEY belum diatur di .env';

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
                : 'Galat API Brevo';

            return false;
        } catch (Throwable) {
            $error = 'Gagal terhubung ke API Brevo.';

            return false;
        }
    }
}
