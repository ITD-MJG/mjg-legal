<?php

namespace App\Services\Notifications;

use App\Services\Notifications\Channels\BrevoChannel;
use App\Services\Notifications\Channels\ConfiguredMailerChannel;
use App\Services\Notifications\Channels\ResendChannel;

class MailSender
{
    public function __construct(
        private readonly ConfiguredMailerChannel $configuredMailer,
        private readonly BrevoChannel $brevo,
        private readonly ResendChannel $resend,
    ) {}

    public function send(
        string $to,
        string $subject,
        string $html,
        array $agreement = [],
        ?string &$channel = null,
        ?string &$error = null,
    ): bool {
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'Alamat email penerima tidak valid.';

            return false;
        }

        $lastError = null;

        if (trim((string) env('BREVO_API_KEY', '')) !== '') {
            if ($this->brevo->send($to, $subject, $html, $error)) {
                $channel = 'SENT_BREVO_API';

                return true;
            }
            $lastError = $error;
        }

        if (trim((string) env('RESEND_API_KEY', '')) !== '') {
            if ($this->resend->send($to, $subject, $html, $error)) {
                $channel = 'SENT_RESEND_API';

                return true;
            }
            $lastError = $error ?: $lastError;
        }

        $defaultMailer = config('mail.default', 'log');
        if ($defaultMailer === 'array' || ($defaultMailer === 'log' && app()->runningUnitTests())) {
            if ($this->configuredMailer->send($to, $subject, $html, $error)) {
                $channel = 'SENT_LARAVEL_MAIL';

                return true;
            }
            $lastError = $error ?: $lastError;
        }

        $status = $this->smtpStatus();
        if ($status['ready'] && $status['source'] === 'env') {
            if ($this->configuredMailer->send($to, $subject, $html, $error)) {
                $channel = 'SENT_ENV_SMTP';

                return true;
            }
            $lastError = $error ?: $lastError;
        }

        $channel = 'NEEDS_RELAY';
        $error = $lastError;

        return false;
    }

    public function smtpStatus(): array
    {
        $defaultMailer = config('mail.default', 'log');
        $envUser = trim((string) config('mail.mailers.smtp.username', ''));
        $envPass = trim((string) config('mail.mailers.smtp.password', ''));

        if ($defaultMailer === 'smtp'
            && $envUser !== '' && strtolower($envUser) !== 'null'
            && $envPass !== '' && strtolower($envPass) !== 'null') {
            return [
                'ready' => true,
                'source' => 'env',
                'sender_email' => config('mail.from.address') ?: $envUser,
                'host' => config('mail.mailers.smtp.host', 'smtp.gmail.com'),
            ];
        }

        return [
            'ready' => false,
            'source' => 'relay',
            'sender_email' => 'FormSubmit Cloud Relay',
            'host' => 'formsubmit.co',
        ];
    }
}
