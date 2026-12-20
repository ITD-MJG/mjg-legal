<?php

namespace App\Actions\Notifications;

use App\Models\SmtpSetting;

class SaveSmtpSettings
{
    public function execute(array $input): SmtpSetting
    {
        $smtp = SmtpSetting::find(1) ?? SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => false,
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_username' => '',
            'smtp_password' => '',
            'sender_name' => 'Medquest Agreement Alert (LAC)',
            'sender_email' => 'noreply@medquest.co.id',
        ]);

        $enabled = filter_var($input['smtp_enabled'] ?? $smtp->smtp_enabled, FILTER_VALIDATE_BOOLEAN);
        $host = trim((string) ($input['smtp_host'] ?? 'smtp.gmail.com'));
        $portInput = $input['smtp_port'] ?? null;
        if (is_string($portInput)) {
            $portInput = trim($portInput);
        }
        $port = ($portInput === null || $portInput === '') ? 587 : max(1, (int) $portInput);
        $encryption = strtolower(trim((string) ($input['smtp_encryption'] ?? 'tls')));
        if (! in_array($encryption, ['tls', 'ssl', ''], true)) {
            $encryption = 'tls';
        }
        $username = trim((string) ($input['smtp_username'] ?? ''));
        $rawPass = str_replace(' ', '', trim((string) ($input['smtp_password'] ?? '')));
        $password = $rawPass !== '' ? $rawPass : (string) $smtp->smtp_password;
        $senderName = trim((string) ($input['sender_name'] ?? 'Medquest Agreement Alert (LAC)'));
        $senderEmail = trim((string) ($input['sender_email'] ?? ''));
        if ($senderEmail === '') {
            $senderEmail = $username !== '' ? $username : 'noreply@medquest.co.id';
        }

        $smtp->update([
            'smtp_enabled' => $enabled,
            'smtp_host' => $host ?: 'smtp.gmail.com',
            'smtp_port' => $port,
            'smtp_encryption' => $encryption,
            'smtp_username' => $username,
            'smtp_password' => $password,
            'sender_name' => $senderName ?: 'Medquest Agreement Alert (LAC)',
            'sender_email' => $senderEmail,
            'updated_at' => now(),
        ]);

        return $smtp->fresh();
    }
}
