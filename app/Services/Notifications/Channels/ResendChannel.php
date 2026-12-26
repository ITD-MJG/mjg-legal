<?php

namespace App\Services\Notifications\Channels;

use Illuminate\Support\Facades\Http;
use Throwable;

class ResendChannel
{
    public function send(string $to, string $subject, string $html, ?string &$error = null): bool
    {
        $apiKey = trim((string) env('RESEND_API_KEY', ''));
        if ($apiKey === '') {
            $error = 'RESEND_API_KEY belum diatur di .env';

            return false;
        }

        $fromName = env('MAIL_FROM_NAME') ?: 'Medquest Legal Alert (LAC)';
        $fromAddress = env('RESEND_FROM') ?: 'onboarding@resend.dev';

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->timeout(10)->post('https://api.resend.com/emails', [
                'from' => $fromName.' <'.$fromAddress.'>',
                'to' => [$to],
                'subject' => $subject,
                'html' => $html,
            ]);

            $decoded = $response->json();
            if (is_array($decoded) && ! empty($decoded['id'])) {
                return true;
            }

            $error = is_array($decoded) && ! empty($decoded['message'])
                ? (string) $decoded['message']
                : 'Galat API Resend';

            return false;
        } catch (Throwable) {
            $error = 'Gagal terhubung ke API Resend.';

            return false;
        }
    }
}
