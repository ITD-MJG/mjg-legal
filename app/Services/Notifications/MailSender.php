<?php

namespace App\Services\Notifications;

use App\Models\SmtpSetting;
use App\Services\Notifications\Channels\BrevoChannel;
use App\Services\Notifications\Channels\ConfiguredMailerChannel;
use App\Services\Notifications\Channels\DynamicSmtpChannel;
use App\Services\Notifications\Channels\ResendChannel;
use Throwable;

class MailSender
{
    public function __construct(
        private readonly DynamicSmtpChannel $dynamicSmtp,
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

        try {
            $smtp = SmtpSetting::find(1);
        } catch (Throwable) {
            $smtp = null;
        }

        if ($smtp && $smtp->smtp_enabled
            && trim((string) $smtp->smtp_username) !== ''
            && trim((string) $smtp->smtp_password) !== '') {
            if ($this->dynamicSmtp->send($smtp, $to, $subject, $html, $error)) {
                $channel = 'SENT_GMAIL_SMTP';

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
        try {
            $smtp = SmtpSetting::find(1);
            if ($smtp && $smtp->smtp_enabled
                && trim((string) $smtp->smtp_username) !== ''
                && trim((string) $smtp->smtp_password) !== '') {
                return [
                    'ready' => true,
                    'source' => 'db',
                    'sender_email' => $smtp->sender_email ?: $smtp->smtp_username,
                    'host' => $smtp->smtp_host ?: 'smtp.gmail.com',
                ];
            }
        } catch (Throwable) {
        }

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
