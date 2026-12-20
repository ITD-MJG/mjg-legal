<?php

namespace Tests\Feature;

use App\Actions\Agreements\UpdateAgreement;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\UserApprovals\Index as UserApprovalsIndex;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Policies\NotificationPolicy;
use App\Services\Import\ImportExecutor;
use App\Services\Import\ImportPreview;
use App\Services\Notifications\MailSender;
use App\Services\Notifications\NotificationDispatcher;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = []): User
    {
        static $n = 0;
        $n++;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Review User '.$n,
            'kode_singkatan' => 'RV'.$n,
            'email' => 'review'.$n.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'allowed_departments' => null,
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function agreement(array $overrides = [], ?User $creator = null): Agreement
    {
        $creator ??= $this->user('admin');

        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'BERJALAN',
            'no_urut_dokumen' => 731,
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'document_title' => 'Title',
            'document_number' => 'DOC-1',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'SN-1',
            'effective_date' => '2026-01-15',
            'effective_date_na' => false,
            'expiry_date' => '2027-12-31',
            'expiry_date_na' => false,
            'note' => 'Original note',
            'created_by_user_id' => $creator->id,
            'created_by_code' => $creator->kode_singkatan,
            'created_by_log' => 'OLD, 15 JAN 2026',
        ], $overrides));
    }

    public function test_partial_patch_preserves_untouched_fields_and_notification_logs(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement([
            'created_by_user_id' => $admin->id,
            'created_by_code' => $admin->kode_singkatan,
            'notif_h30_sent_at' => now(),
        ]);
        EmailNotification::create([
            'agreement_id' => $agreement->id,
            'user_id' => $admin->id,
            'recipient_email' => 'r@example.test',
            'recipient_code' => 'ALERT',
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Subject',
            'body_html' => '<p>Body</p>',
            'status_kirim' => 'SENT_LARAVEL_MAIL',
            'keterangan_status' => 'sent',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        app(UpdateAgreement::class)->execute($agreement, ['status_proses' => 'BERJALAN'], $admin);

        $fresh = $agreement->fresh();
        $this->assertSame('DOC-1', $fresh->document_number);
        $this->assertSame('SN-1', $fresh->serial_number);
        $this->assertSame('2026-01-15', $fresh->effective_date);
        $this->assertSame('2027-12-31', $fresh->expiry_date);
        $this->assertSame('Original note', $fresh->note);
        $this->assertSame('OLD, 15 JAN 2026', $fresh->created_by_log);
        $this->assertNotNull($fresh->notif_h30_sent_at);
        $this->assertSame(1, EmailNotification::where('agreement_id', $agreement->id)->count());
    }

    public function test_import_rejects_drafting_for_legacy_users_and_does_not_update_out_of_scope_duplicates(): void
    {
        $legacy = $this->user('user', [
            'kode_singkatan' => 'IMPLEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $other = $this->user('admin');

        $path = '/tmp/opencode/review_import.csv';
        file_put_contents($path, "No.,Doc Type,Dept,Document Number,Customer,Product Description,Expiry Date,Status\n1,COOPERATION,GA,D-1,RS A,Produk,20/02/2026,On Process\n");

        $preview = app(ImportPreview::class)->create($legacy, $path, 'review_import.csv', 'DRAFTING_REVIEW', 'MHO', 'AUTO');
        $this->assertFalse($preview['ok']);

        $hidden = $this->agreement([
            'created_by_user_id' => $other->id,
            'created_by_code' => $other->kode_singkatan,
            'department' => 'GA',
            'document_number' => 'DUP-1',
            'customer' => 'Hidden Customer',
        ]);

        $row = [
            'doc_type' => 'COOPERATION',
            'department' => 'MHO',
            'document_number' => 'DUP-1',
            'document_title' => null,
            'issued_by' => null,
            'principal_name' => null,
            'customer' => 'Attacker Customer',
            'product_description' => 'Product',
            'form_of_agreement' => null,
            'serial_number' => 'N/A',
            'effective_date' => null,
            'effective_date_na' => 1,
            'expiry_date' => null,
            'expiry_date_na' => 1,
            'status_proses' => 'PENGAJUAN',
            'tanggal_selesai' => null,
            'status_reason' => '',
            'note' => 'N/A',
            'created_by_code' => null,
            'created_by_log' => null,
            'duplicate_id' => $hidden->id,
        ];
        $previewPayload = [
            'filename' => 'review_import.csv',
            'rows' => [$row],
            'options' => ['default_dept' => 'MHO'],
        ];

        app(ImportExecutor::class)->confirm($previewPayload, [0], [], 'update', $legacy);
        $this->assertSame('Hidden Customer', $hidden->fresh()->customer);

        $this->expectException(AuthorizationException::class);
        app(ImportExecutor::class)->confirm($previewPayload, [0], ['row_doc_type' => [0 => 'DRAFTING_REVIEW']], 'insert', $legacy);
    }

    public function test_legacy_dashboard_props_do_not_leak_drafting_metadata(): void
    {
        $legacy = $this->user('user', [
            'kode_singkatan' => 'PRIVLEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051', 'department' => 'MHO']);

        $component = Livewire::actingAs($legacy)
            ->withQueryParams([])
            ->test(DocumentsIndex::class);

        $this->assertSame([], $component->viewData('draftingParentMap'));
        $this->assertSame([], $component->viewData('suggestedChildDocNos'));
    }

    public function test_mail_sender_falls_through_failed_brevo_to_configured_mailer(): void
    {
        putenv('BREVO_API_KEY=test-key');
        $_ENV['BREVO_API_KEY'] = 'test-key';
        $_SERVER['BREVO_API_KEY'] = 'test-key';
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'down'], 500)]);

        try {
            $channel = null;
            $error = null;
            $ok = app(MailSender::class)->send('recipient@example.test', 'Subject', '<p>Body</p>', [], $channel, $error);
            $this->assertTrue($ok);
            $this->assertSame('SENT_LARAVEL_MAIL', $channel);
        } finally {
            putenv('BREVO_API_KEY');
            unset($_ENV['BREVO_API_KEY'], $_SERVER['BREVO_API_KEY']);
        }
    }

    public function test_account_approval_flash_escapes_user_html(): void
    {
        $super = $this->user('superadmin', ['kode_singkatan' => 'SUPERX']);
        $pending = $this->user('user', [
            'kode_singkatan' => 'XS',
            'nama_lengkap' => '<img src=x onerror=alert(1)>',
            'status' => 'pending',
            'email' => null,
        ]);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('approve', $pending->id)
            ->assertRedirect();

        $toast = session('toasts.0');
        $this->assertSame('Account <img src=x onerror=alert(1)> (XS) has been APPROVED! Notification email dispatched. The user can now sign in.', $toast['description']);

        $this->blade('<x-toaster />')
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_brevo_resend_delivered_logs_are_not_resent(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement([
            'created_by_user_id' => $admin->id,
            'created_by_code' => $admin->kode_singkatan,
            'expiry_date' => date('Y-m-d', strtotime('+30 days')),
        ]);
        $agreement->update(['document_number' => 'DOC-1']);
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => true,
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_username' => 'mailer@example.test',
            'smtp_password' => 'secret',
            'sender_name' => 'Sender',
            'sender_email' => 'sender@example.test',
        ]);
        EmailNotification::create([
            'agreement_id' => $agreement->id,
            'user_id' => $admin->id,
            'recipient_email' => $admin->email,
            'recipient_code' => 'ALERT',
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Subject',
            'body_html' => '<p>Body</p>',
            'status_kirim' => 'SENT_BREVO_API',
            'keterangan_status' => 'sent',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $result = app(NotificationDispatcher::class)->dispatchAgreementNotification($agreement->fresh(), 'H-30', false);

        $this->assertTrue($result['skipped'] ?? false);
        $this->assertSame(1, EmailNotification::where('agreement_id', $agreement->id)->count());
    }

    public function test_reference_seeder_is_non_destructive(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Custom Name']);
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => true,
            'smtp_host' => 'smtp.custom.test',
            'smtp_port' => 465,
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'custom@example.test',
            'smtp_password' => 'secret',
            'sender_name' => 'Custom Sender',
            'sender_email' => 'custom@example.test',
        ]);

        $this->seed(ReferenceDataSeeder::class);
        $this->seed(ReferenceDataSeeder::class);

        $smtp = SmtpSetting::find(1);
        $this->assertTrue((bool) $smtp->smtp_enabled);
        $this->assertSame('smtp.custom.test', $smtp->smtp_host);
        $this->assertSame('secret', $smtp->smtp_password);
        $this->assertSame('Custom Sender', $smtp->sender_name);
        $this->assertSame('Custom Name', Department::where('kode_dept', 'MHO')->firstOrFail()->nama_dept);
    }

    public function test_deployment_docs_and_readme_warn_against_demo_seeder(): void
    {
        $readme = (string) file_get_contents(base_path('README.md'));
        $this->assertStringNotContainsString('migrate --seed', $readme);
        $this->assertStringContainsString('RolesAndPermissionsSeeder', $readme);
        $this->assertStringContainsString('DemoSeeder', $readme);
        $this->assertFileExists(base_path('docs/DEPLOYMENT.md'));
    }

    public function test_baseline_migration_rollback_drops_all_managed_tables(): void
    {
        $baseline = require database_path('migrations/2026_12_19_000002_create_medquest_tables.php');
        $baseline->down();
        foreach (['agreement_histories', 'email_notifications', 'notification_recipients', 'agreements', 'departments', 'smtp_settings'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table {$table} should be dropped on rollback");
        }
        $baseline->up();
    }

    public function test_ui_query_and_sort_values_match_server_contract(): void
    {
        $filters = (string) file_get_contents(resource_path('views/livewire/documents/partials/filters.blade.php'));
        $table = (string) file_get_contents(resource_path('views/livewire/documents/partials/table.blade.php'));
        $listing = (string) file_get_contents(app_path('Livewire/Concerns/InteractsWithDocumentListing.php'));
        $export = (string) file_get_contents(resource_path('views/livewire/export/index.blade.php'));

        $this->assertStringContainsString('pending_docno', $filters);
        $this->assertStringNotContainsString('pending_doc_no', $filters);
        foreach (['EXPIRED', 'H90_60', 'H30_14', 'H7_3', 'DEADLINE_ALL', 'ACTIVE'] as $status) {
            $this->assertStringContainsString('value="'.$status.'"', $filters);
            $this->assertStringContainsString('value="'.$status.'"', $export);
        }
        $this->assertStringNotContainsString('id="filter-sort"', $filters);
        foreach (['document_number', 'detail', 'department', 'status', 'effective', 'expiry'] as $column) {
            $this->assertStringContainsString("'".$column."'", $listing);
            $this->assertStringContainsString('data-column="{{ $column }}"', $table);
        }
    }

    public function test_mutation_endpoints_flash_legacy_validation_errors_and_empty_note_does_not_flash_success(): void
    {
        $admin = $this->user('admin');
        $drafting = $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051', 'created_by_user_id' => $admin->id, 'created_by_code' => $admin->kode_singkatan]);
        $coop = $this->agreement(['created_by_user_id' => $admin->id, 'created_by_code' => $admin->kode_singkatan]);

        $lastToast = function (): array {
            $toasts = session('toasts', []);

            return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
        };

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->call('updateDraftingDates', ['requested_date' => '31/02/2026'])
            ->assertHasErrors('requested_date');
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Invalid date format', (string) ($lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $coop->uuid])
            ->call('storeNote', ['catatan_baru' => 'Test', 'new_expiry_date' => '31/02/2026'])
            ->assertHasErrors();
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Invalid New Expiry Date', (string) ($lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->call('fillDocumentNumber', '')
            ->assertHasErrors();
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Please enter a valid Document Number.', (string) ($lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $coop->uuid])
            ->call('storeFile', UploadedFile::fake()->createWithContent('bad.exe', 'x'))
            ->assertHasErrors();
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('File format must be PDF', (string) ($lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $coop->uuid])
            ->call('storeNote', ['catatan_baru' => ''])
            ->assertRedirect();
        $this->assertNotSame('success', $lastToast()['category'] ?? null);
    }

    public function test_detail_validation_failures_redirect_back_with_visible_errors_and_toast(): void
    {
        $admin = $this->user('admin');
        $drafting = $this->agreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '051',
            'created_by_user_id' => $admin->id,
            'created_by_code' => $admin->kode_singkatan,
        ]);
        $coop = $this->agreement([
            'document_number' => 'DOC-9',
            'expiry_date' => '2027-12-31',
            'created_by_user_id' => $admin->id,
            'created_by_code' => $admin->kode_singkatan,
        ]);

        $lastToast = function (): array {
            $toasts = session('toasts', []);

            return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
        };

        $draftingUrl = route('documents.show', ['document' => $drafting->uuid]);
        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->set('draftingForm.requested_date', '31/02/2026')
            ->call('updateDraftingDates')
            ->assertHasErrors('requested_date')
            ->assertRedirect($draftingUrl);
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Invalid date format', (string) ($lastToast()['description'] ?? ''));
        $this->actingAs($admin)->get($draftingUrl)
            ->assertOk()
            ->assertSee('Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy (one per line).')
            ->assertSee('data-category="error"', false);

        $coopUrl = route('documents.show', ['document' => $coop->uuid]);
        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $coop->uuid])
            ->set('noteForm.catatan_baru', 'Test')
            ->set('noteForm.new_expiry_date', '31/02/2026')
            ->call('storeNote')
            ->assertHasErrors('new_expiry_date')
            ->assertRedirect($coopUrl);
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Invalid New Expiry Date', (string) ($lastToast()['description'] ?? ''));
        $this->assertSame('2027-12-31', $coop->fresh()->expiry_date);
        $this->actingAs($admin)->get($coopUrl)
            ->assertOk()
            ->assertSee('Invalid New Expiry Date format. Please use dd/mm/yyyy.')
            ->assertSee('data-category="error"', false);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $coop->uuid])
            ->set('statusForm.status_proses', ['INVALID'])
            ->call('updateStatus')
            ->assertHasErrors('status_proses')
            ->assertRedirect($coopUrl);
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('status proses', strtolower((string) ($lastToast()['description'] ?? '')));
        $this->actingAs($admin)->get($coopUrl)
            ->assertOk()
            ->assertSee('data-category="error"', false)
            ->assertSeeText('status proses');

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->set('documentNumberForm.document_number', '')
            ->call('fillDocumentNumber')
            ->assertHasErrors('document_number')
            ->assertRedirect($draftingUrl);
        $this->assertSame('error', $lastToast()['category'] ?? null);
        $this->assertStringContainsString('Please enter a valid Document Number.', (string) ($lastToast()['description'] ?? ''));
        $this->assertSame('051', $drafting->fresh()->document_number);
        $this->actingAs($admin)->get($draftingUrl)
            ->assertOk()
            ->assertSee('Please enter a valid Document Number.')
            ->assertSee('data-category="error"', false);
    }

    public function test_notification_logs_respect_agreement_visibility_for_drafting_records(): void
    {
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LOGLEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $drafting = $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'MHO', 'document_number' => 'SECRET-DRAFT']);
        $coop = $this->agreement(['department' => 'MHO', 'document_number' => 'PUBLIC-COOP']);
        $draftLog = EmailNotification::create([
            'agreement_id' => $drafting->id,
            'user_id' => $legacy->id,
            'recipient_email' => 'legacy@example.test',
            'recipient_code' => $legacy->kode_singkatan,
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Secret',
            'body_html' => '<p>Secret</p>',
            'status_kirim' => 'SENT_LARAVEL_MAIL',
            'keterangan_status' => 'sent',
            'is_read' => false,
            'sent_at' => now(),
        ]);
        EmailNotification::create([
            'agreement_id' => $coop->id,
            'user_id' => $legacy->id,
            'recipient_email' => 'legacy@example.test',
            'recipient_code' => $legacy->kode_singkatan,
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Public',
            'body_html' => '<p>Public</p>',
            'status_kirim' => 'SENT_LARAVEL_MAIL',
            'keterangan_status' => 'sent',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        Livewire::actingAs($legacy)
            ->test(NotificationsIndex::class)
            ->assertViewHas('emailLogs', fn ($logs) => count($logs) === 1 && ($logs[0]['subject'] ?? null) === 'Public');

        $this->assertFalse(app(NotificationPolicy::class)->viewLog($legacy, $draftLog));
    }
}
