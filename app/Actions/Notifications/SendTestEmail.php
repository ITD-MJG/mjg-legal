<?php

namespace App\Actions\Notifications;

use App\Services\Notifications\MailSender;

class SendTestEmail
{
    public function __construct(private readonly MailSender $mail) {}

    public function execute(string $to): array
    {
        $channel = null;
        $error = null;

        $ok = $this->mail->send(
            $to,
            '[MEDQUEST TEST] Email Gateway Verification',
            '<p>Hello,</p><p>Your Medquest Legal Document Monitoring email gateway is active and ready to send automated H-90 to Hari H reminders.</p>',
            [],
            $channel,
            $error,
        );

        return ['ok' => $ok, 'channel' => $channel, 'error' => $error];
    }
}
