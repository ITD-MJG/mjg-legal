<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\EmailNotification;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationDispatcherTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgreement(array $overrides = []): Agreement
    {
        $creator = User::firstOrCreate(
            ['kode_singkatan' => 'CRE'],
            [
                'nama_lengkap' => 'Creator',
                'email' => 'creator@example.com',
                'password' => 'secret123',
                'departemen_default' => 'LAC',
                'role' => 'user',
                'status' => 'approved',
            ]
        );

        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'BERJALAN',
            'no_urut_dokumen' => 1,
            'department' => 'LAC',
            'document_title' => 'Test Agreement',
            'document_number' => 'DOC-001',
            'customer' => 'Customer A',
            'product_description' => 'Product A',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date' => now()->addDays(20)->toDateString(),
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => $creator->kode_singkatan,
            'created_by_log' => 'CRE, '.now()->format('d M Y'),
        ], $overrides));
    }

    public function test_dispatch_success_logs_email_updates_milestone_and_writes_outbox(): void
    {
        $agreement = $this->makeAgreement();
        $dispatcher = app(NotificationDispatcher::class);

        $result = $dispatcher->dispatchAgreementNotification($agreement, 'H-30');

        $this->assertTrue($result['success']);
        $this->assertSame('creator@example.com', $result['recipient']);
        $this->assertSame('H-30', $result['tipe']);
        $this->assertSame('SENT_LARAVEL_MAIL', $result['status']);
        $this->assertCount(1, $result['results']);

        $log = EmailNotification::first();
        $this->assertNotNull($log);
        $this->assertSame($agreement->id, $log->agreement_id);
        $this->assertSame('creator@example.com', $log->recipient_email);
        $this->assertSame('H-30', $log->tipe_notif);
        $this->assertSame(20, $log->days_remaining);
        $this->assertSame('SENT_LARAVEL_MAIL', $log->status_kirim);

        $this->assertNotNull($agreement->fresh()->notif_h30_sent_at);

        $files = glob(storage_path('app/mail_outbox/email_h30_agr'.$agreement->id.'_*.html')) ?: [];
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    public function test_dispatch_skips_already_delivered_recipient_but_force_resends(): void
    {
        $agreement = $this->makeAgreement();
        $dispatcher = app(NotificationDispatcher::class);

        $dispatcher->dispatchAgreementNotification($agreement, 'H-30');
        $second = $dispatcher->dispatchAgreementNotification($agreement, 'H-30');

        $this->assertFalse($second['success']);
        $this->assertTrue($second['skipped']);
        $this->assertSame([], $second['results']);
        $this->assertSame(1, EmailNotification::count());

        $forced = $dispatcher->dispatchAgreementNotification($agreement, 'H-30', true);
        $this->assertTrue($forced['success']);
        $this->assertCount(1, $forced['results']);
        $this->assertSame(2, EmailNotification::count());
    }

    public function test_dispatch_failed_mail_logs_failure_without_timestamp(): void
    {
        putenv('BREVO_API_KEY=test-key');
        $_ENV['BREVO_API_KEY'] = 'test-key';
        $_SERVER['BREVO_API_KEY'] = 'test-key';
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.username' => '',
            'mail.mailers.smtp.password' => '',
        ]);
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => true,
            'smtp_host' => '127.0.0.1',
            'smtp_port' => 1,
            'smtp_encryption' => 'tls',
            'smtp_username' => 'mailer@example.test',
            'smtp_password' => 'secret',
            'sender_name' => 'Sender',
            'sender_email' => 'sender@example.test',
        ]);
        Http::fake([
            'api.brevo.com/*' => Http::response(['message' => 'bad key'], 400),
            'formsubmit.co/*' => Http::response(['success' => false], 200),
        ]);

        try {
            $agreement = $this->makeAgreement();
            $result = app(NotificationDispatcher::class)->dispatchAgreementNotification($agreement, 'H-30');
        } finally {
            putenv('BREVO_API_KEY');
            unset($_ENV['BREVO_API_KEY'], $_SERVER['BREVO_API_KEY']);
        }

        $this->assertFalse($result['success']);
        $log = EmailNotification::first();
        $this->assertNotNull($log);
        $this->assertSame('SMTP_FAILED', $log->status_kirim);
        $this->assertNotSame('', (string) $log->keterangan_status);
        $this->assertNull($agreement->fresh()->notif_h30_sent_at);
    }

    public function test_dispatch_without_recipients_returns_message(): void
    {
        $agreement = $this->makeAgreement([
            'created_by_user_id' => 99999,
            'created_by_code' => 'NONE',
        ]);

        $result = app(NotificationDispatcher::class)->dispatchAgreementNotification($agreement, 'H-30');

        $this->assertFalse($result['success']);
        $this->assertSame('No valid recipient email addresses found.', $result['message']);
        $this->assertSame([], $result['results']);
        $this->assertSame(0, EmailNotification::count());
    }

    public function test_scanner_throttles_force_bypasses_and_skips_excluded_statuses(): void
    {
        Cache::flush();
        $agreement = $this->makeAgreement();
        $this->makeAgreement([
            'status_proses' => 'SELESAI',
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
        $this->makeAgreement([
            'status_proses' => 'CANCELED',
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '',
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
        $this->makeAgreement([
            'expiry_date' => null,
            'expiry_date_na' => true,
        ]);

        $scanner = app(DeadlineScanner::class);
        $first = $scanner->run(false);
        $this->assertCount(2, $first);
        $this->assertSame('H-30', $first[0]['tipe']);
        $this->assertNotNull($agreement->fresh()->notif_h30_sent_at);

        $this->assertSame([], $scanner->run(false));

        $second = $this->makeAgreement(['no_urut_dokumen' => 2]);
        $forced = $scanner->run(true);
        $this->assertNotEmpty($forced);
        $this->assertNotNull($second->fresh()->notif_h30_sent_at);
    }

    public function test_account_approved_notification_sends_for_valid_email(): void
    {
        $user = User::create([
            'nama_lengkap' => 'Approved User',
            'kode_singkatan' => 'APP',
            'email' => 'approved@example.com',
            'password' => 'secret123',
            'departemen_default' => 'LAC',
            'role' => 'user',
            'status' => 'pending',
        ]);

        $this->assertTrue(app(NotificationDispatcher::class)->sendAccountApprovedNotification($user));
        $this->assertFalse(app(NotificationDispatcher::class)->sendAccountApprovedNotification(new User(['email' => 'invalid'])));
    }
}
