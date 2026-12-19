<?php

namespace App\Services\Notifications;

use App\Enums\NotificationMilestone;
use App\Models\Agreement;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\Notifications\Channels\RelayChannel;

class NotificationDispatcher
{
    public function __construct(
        private readonly MailSender $mailSender,
        private readonly ExpiryCalculator $expiry,
    ) {}

    public function smtpStatus(): array
    {
        return $this->mailSender->smtpStatus();
    }

    public function dispatchAgreementNotification(Agreement $agreementModel, string $tipeNotif, bool $forceSend = false): array
    {
        $agreement = $agreementModel->toArray();
        $targets = RecipientResolver::resolve($agreement);
        if (empty($targets)) {
            return ['success' => false, 'results' => [], 'message' => 'No valid recipient email addresses found.'];
        }

        $days = $this->expiry->daysUntilExpiry($agreement['expiry_date'] ?? null);
        $subject = MessageBuilder::expirySubject($agreement, $tipeNotif, $days);
        $stageSubject = $tipeNotif === 'H-0' ? 'HARI H (H-0)' : $tipeNotif;
        $docLabel = ! empty($agreement['document_title'])
            ? $agreement['document_title']
            : ($agreement['customer'] ?? '-');

        $smtpStatus = $this->smtpStatus();
        $deliveredStatuses = ['SENT_GMAIL_SMTP', 'SENT_ENV_SMTP', 'SENT_LARAVEL_MAIL', 'SENT TO GMAIL', 'SENT_BREVO_API', 'SENT_RESEND_API'];
        $existingLogs = EmailNotification::where('agreement_id', $agreement['id'])
            ->where('tipe_notif', $tipeNotif)
            ->get(['recipient_email', 'status_kirim']);

        $alreadyDeliveredEmails = [];
        $alreadyWaitingEmails = [];
        foreach ($existingLogs as $log) {
            $email = strtolower(trim((string) $log->recipient_email));
            if (in_array((string) $log->status_kirim, $deliveredStatuses, true)) {
                $alreadyDeliveredEmails[$email] = true;
            } else {
                $alreadyWaitingEmails[$email] = true;
            }
        }

        $outboxDir = storage_path('app/mail_outbox');
        if (! is_dir($outboxDir)) {
            @mkdir($outboxDir, 0775, true);
        }

        $dispatchedList = [];
        $anySuccess = false;
        $relay = app(RelayChannel::class);

        foreach ($targets as $target) {
            $emailKey = strtolower(trim((string) $target['email']));
            if (! $forceSend && isset($alreadyDeliveredEmails[$emailKey])) {
                continue;
            }
            if (! $forceSend && ! $smtpStatus['ready'] && isset($alreadyWaitingEmails[$emailKey])) {
                continue;
            }

            $htmlBody = MessageBuilder::expiryHtml($agreement, $target, $tipeNotif, $days);
            $safeFile = 'email_'.strtolower(str_replace('-', '', $tipeNotif)).'_agr'.$agreement['id'].'_'
                .substr(md5($emailKey), 0, 6).'_'.date('Ymd_His').'.html';
            @file_put_contents($outboxDir.'/'.$safeFile, $htmlBody);

            $channel = null;
            $sendErr = null;
            $sentOk = $this->mailSender->send(
                $target['email'],
                $subject,
                $htmlBody,
                $agreement,
                $channel,
                $sendErr,
            );

            if (! $sentOk && $channel === 'NEEDS_RELAY') {
                if ($relay->sendZeroConfig($target['email'], $subject, $agreement, $target, $tipeNotif)) {
                    $sentOk = true;
                    $channel = 'SENT TO GMAIL';
                }
            }

            if ($sentOk) {
                $anySuccess = true;
                $statusKirim = $channel ?: 'SENT_GMAIL_SMTP';
                $keterangan = 'Automatically sent to '.$target['email'];
            } else {
                $statusKirim = $sendErr ? 'SMTP_FAILED' : 'AWAITING ACTIVATE CLICK IN GMAIL';
                $keterangan = $sendErr ?: ('Check Inbox/Spam '.$target['email'].' or configure System SMTP.');
            }

            EmailNotification::create([
                'agreement_id' => $agreement['id'],
                'user_id' => $target['user_id'] ?? 0,
                'recipient_email' => $target['email'],
                'recipient_code' => $target['kode_singkatan'] ?? 'PIC',
                'tipe_notif' => $tipeNotif,
                'days_remaining' => $days,
                'subject' => $subject,
                'body_html' => $htmlBody,
                'status_kirim' => $statusKirim,
                'keterangan_status' => $keterangan,
                'is_read' => false,
                'sent_at' => now(),
            ]);

            $dispatchedList[] = [
                'success' => $sentOk,
                'recipient' => $target['email'],
                'kode' => $target['kode_singkatan'] ?? 'PIC',
                'customer' => $docLabel,
                'tipe' => $stageSubject,
                'status' => $statusKirim,
                'message' => $keterangan,
            ];
        }

        if ($anySuccess) {
            $milestone = NotificationMilestone::tryFrom($tipeNotif);
            if ($milestone) {
                $agreementModel->update([$milestone->notifColumn() => now()]);
            }
        }

        if (empty($dispatchedList)) {
            return ['success' => false, 'skipped' => true, 'results' => [], 'message' => 'All recipients already notified for this stage.'];
        }

        $first = $dispatchedList[0];

        return [
            'success' => $anySuccess,
            'recipient' => $first['recipient'],
            'kode' => $first['kode'],
            'customer' => $first['customer'],
            'tipe' => $first['tipe'],
            'status' => $first['status'],
            'message' => $first['message'],
            'results' => $dispatchedList,
        ];
    }

    public function runAutoExpiryNotifications(bool $force = false): array
    {
        return app(DeadlineScanner::class)->run($force);
    }

    public function sendAccountApprovedNotification(User $user): bool
    {
        if (empty($user->email) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $subject = MessageBuilder::approvedAccountSubject($user);
        $html = MessageBuilder::approvedAccountHtml($user);
        $channel = null;

        if ($this->mailSender->send($user->email, $subject, $html, [], $channel)) {
            return true;
        }

        return app(RelayChannel::class)->postFormSubmit($user->email, [
            '_subject' => $subject,
            '_template' => 'table',
            '_captcha' => 'false',
            'Status' => 'APPROVED',
            'Nama_Lengkap' => $user->nama_lengkap,
            'Kode_User' => $user->kode_singkatan,
            'Login_URL' => route('login'),
        ]);
    }
}
