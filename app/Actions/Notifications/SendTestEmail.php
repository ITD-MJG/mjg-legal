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
            '[MEDQUEST UJI] Verifikasi gateway email',
            '<p>Halo,</p><p>Gateway email Medquest Legal Document Monitoring Anda aktif dan siap mengirim pengingat otomatis H-90 sampai Hari H.</p>',
            [],
            $channel,
            $error,
        );

        return ['ok' => $ok, 'channel' => $channel, 'error' => $error];
    }
}
