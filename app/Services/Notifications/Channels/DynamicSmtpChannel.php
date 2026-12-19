<?php

namespace App\Services\Notifications\Channels;

use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DynamicSmtpChannel
{
    public function send(?SmtpSetting $smtp, string $to, string $subject, string $html, ?string &$error = null): bool
    {
        if (! $smtp || ! $smtp->smtp_enabled || trim((string) $smtp->smtp_username) === '' || trim((string) $smtp->smtp_password) === '') {
            $error = 'SMTP configuration is not enabled.';

            return false;
        }

        $username = (string) $smtp->smtp_username;
        $fromAddress = (string) ($smtp->sender_email ?: $username);
        $fromName = (string) ($smtp->sender_name ?: 'Medquest Agreement Alert (LAC)');

        try {
            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp.host', $smtp->smtp_host ?: 'smtp.gmail.com');
            Config::set('mail.mailers.smtp.port', (int) ($smtp->smtp_port ?: 587));
            Config::set('mail.mailers.smtp.encryption', $smtp->smtp_encryption ?: 'tls');
            Config::set('mail.mailers.smtp.username', $username);
            Config::set('mail.mailers.smtp.password', $smtp->smtp_password);
            Config::set('mail.from.address', $fromAddress);
            Config::set('mail.from.name', $fromName);
            Mail::purge('smtp');

            Mail::html($html, function ($message) use ($to, $subject, $fromAddress, $fromName) {
                $message->to($to)->subject($subject)->from($fromAddress, $fromName);
            });

            return true;
        } catch (Throwable $e) {
            $error = $e->getMessage();

            return false;
        }
    }
}
