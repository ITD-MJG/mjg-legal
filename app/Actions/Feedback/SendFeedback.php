<?php

namespace App\Actions\Feedback;

use App\Mail\FeedbackSubmitted;
use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendFeedback
{
    public function execute(FeedbackSubmitted $mail): bool
    {
        if (blank(config('feedback.to'))) {
            report(new \RuntimeException('FEEDBACK_TO is not set.'));

            return false;
        }

        try {
            $this->useSavedSmtpSettings();
            Mail::to(config('feedback.to'))->cc(config('feedback.cc') ?: [])->send($mail);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    // Same source as the app's other mail: SMTP Settings override .env.
    private function useSavedSmtpSettings(): void
    {
        $smtp = SmtpSetting::find(1);

        if (! $smtp?->smtp_enabled || blank($smtp->smtp_username) || blank($smtp->smtp_password)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $smtp->smtp_host ?: 'smtp.gmail.com',
            'mail.mailers.smtp.port' => (int) ($smtp->smtp_port ?: 587),
            'mail.mailers.smtp.encryption' => $smtp->smtp_encryption ?: 'tls',
            'mail.mailers.smtp.username' => $smtp->smtp_username,
            'mail.mailers.smtp.password' => $smtp->smtp_password,
            'mail.from.address' => $smtp->sender_email ?: $smtp->smtp_username,
            'mail.from.name' => $smtp->sender_name ?: config('app.name'),
        ]);
        Mail::purge('smtp');
    }
}
