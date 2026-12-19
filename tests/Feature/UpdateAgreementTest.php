<?php

namespace Tests\Feature;

use App\Actions\Agreements\BulkDeleteAgreements;
use App\Actions\Agreements\DeleteAgreement;
use App\Actions\Agreements\UpdateAgreement;
use App\Http\Requests\Agreements\UpdateAgreementRequest;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\EmailNotification;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateAgreementTest extends TestCase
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
            'nama_lengkap' => ucfirst($role).' '.$n,
            'kode_singkatan' => strtoupper($role[0]).$n.'V'.substr(md5((string) $n), 0, 2),
            'email' => strtolower($role).$n.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function agreement(User $creator, array $overrides = []): Agreement
    {
        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 10,
            'department' => 'MHO',
            'document_title' => 'Agreement Title',
            'document_number' => '001/COOP/2026',
            'issued_by' => null,
            'principal_name' => null,
            'customer' => 'Old Customer',
            'product_description' => 'Old Product',
            'serial_number' => 'N/A',
            'effective_date' => '2026-01-01',
            'effective_date_na' => false,
            'expiry_date' => '2026-12-31',
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => $creator->kode_singkatan,
            'created_by_log' => strtoupper($creator->kode_singkatan).', 01 JAN 2026',
        ], $overrides));
    }

    private function validatePayload(array $payload, ?User $user = null, ?Agreement $agreement = null): void
    {
        $request = UpdateAgreementRequest::create('/agreements/'.($agreement?->id ?? 1), 'PATCH', $payload);
        if ($user) {
            $request->setUserResolver(fn () => $user);
        }
        if ($agreement) {
            $request->setRouteResolver(fn () => new Route('PATCH', '/agreements/'.$agreement->id, ['agreement' => $agreement]));
        }
        $validator = Validator::make($payload, $request->rules(), $request->messages());
        $request->withValidator($validator);
        $validator->validate();
    }

    public function test_update_request_validation_messages(): void
    {
        foreach ([
            [
                ['doc_type' => 'DRAFTING_REVIEW', 'customer' => 'C', 'product_description' => 'P', 'requested_date' => '31/02/2026'],
                'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy.',
            ],
            [
                ['doc_type' => 'COOPERATION', 'effective_date' => 'not-a-date'],
                'Invalid Effective Date format. Please use dd/mm/yyyy.',
            ],
            [
                ['doc_type' => 'COOPERATION', 'expiry_date' => 'not-a-date'],
                'Invalid Expiry Date format. Please use dd/mm/yyyy.',
            ],
            [
                ['doc_type' => 'DRAFTING_REVIEW', 'customer' => '', 'product_description' => 'P'],
                'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.',
            ],
        ] as [$payload, $message]) {
            try {
                $this->validatePayload($payload);
                $this->fail('Expected ValidationException for '.$message);
            } catch (ValidationException $e) {
                $this->assertContains($message, $e->validator->errors()->all());
            }
        }
    }

    public function test_updates_fields_derives_principal_customer_and_appends_stamp_and_history(): void
    {
        Mail::fake();
        $user = $this->user();
        $agreement = $this->agreement($user, [
            'doc_type' => 'PRINCIPAL',
            'department' => 'RA',
            'document_title' => 'Old Title',
            'issued_by' => 'Old Issuer',
            'principal_name' => 'Old Principal',
            'created_by_log' => 'ABC, 01 JAN 2026',
        ]);

        $file = UploadedFile::fake()->create('updated.pdf', 10, 'application/pdf');

        $updated = app(UpdateAgreement::class)->execute($agreement, [
            'department' => 'ra',
            'no_urut_dokumen' => '42',
            'document_title' => 'New Title',
            'document_number' => '099/PRIN/2026',
            'issued_by' => 'New Issuer',
            'principal_name' => 'New Principal',
            'customer' => 'ignored for principal',
            'product_description' => 'ignored for principal',
            'serial_number' => '',
            'effective_date' => '15/01/2026',
            'expiry_date' => '15/12/2026',
            'note' => 'Updated note',
            'created_by_log' => 'ABC, 01 JAN 2026',
            'append_my_stamp' => '1',
            'status_proses' => 'BERJALAN',
        ], $user, $file);

        $this->assertSame('New Issuer', $updated->issued_by);
        $this->assertSame('New Principal', $updated->principal_name);
        $this->assertSame('New Principal', $updated->customer);
        $this->assertSame('New Title', $updated->product_description);
        $this->assertSame('N/A', $updated->serial_number);
        $this->assertSame('Updated note', $updated->note);
        $this->assertSame('2026-01-15', $updated->effective_date);
        $this->assertSame('2026-12-15', $updated->expiry_date);
        $this->assertSame(42, $updated->no_urut_dokumen);
        $this->assertStringEndsWith('.pdf', (string) $updated->file_attachment);
        $this->assertStringContainsString(strtoupper($user->kode_singkatan).', ', (string) $updated->created_by_log);
        $this->assertSame(2, count(explode("\n", (string) $updated->created_by_log)));

        // Second update with same stamp must not duplicate it.
        $again = app(UpdateAgreement::class)->execute($updated, [
            'created_by_log' => $updated->created_by_log,
            'append_my_stamp' => '1',
        ], $user);
        $this->assertSame(2, count(explode("\n", (string) $again->created_by_log)));

        $this->assertDatabaseHas('agreement_histories', [
            'agreement_id' => $agreement->id,
            'aksi' => 'EDIT',
        ]);
    }

    public function test_company_derivation_and_drafting_doc_number_rules(): void
    {
        Mail::fake();
        $admin = $this->user();
        $legacy = $this->user('user', ['departemen_default' => 'ALL', 'allowed_departments' => 'ALL']);

        $company = $this->agreement($admin, ['doc_type' => 'COMPANY']);
        $updatedCompany = app(UpdateAgreement::class)->execute($company, [
            'document_title' => 'New Company Doc',
            'issued_by' => 'Ministry',
            'customer' => 'Whatever',
            'product_description' => 'Whatever',
        ], $admin);
        $this->assertSame('Ministry', $updatedCompany->customer);
        $this->assertSame('New Company Doc', $updatedCompany->product_description);

        $drafting = $this->agreement($admin, [
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '051',
            'customer' => 'Draft Customer',
            'product_description' => 'Draft Product',
            'effective_date_na' => true,
            'expiry_date_na' => true,
        ]);

        // Privileged user can overwrite doc number and gets FILL_DOC_NO history.
        $updated = app(UpdateAgreement::class)->execute($drafting, [
            'document_number' => '051.1',
            'customer' => 'Draft Customer',
            'product_description' => 'Draft Product',
            'effective_date' => '01/01/2026',
            'expiry_date' => '01/01/2027',
        ], $admin);
        $this->assertSame('051.1', $updated->document_number);
        $this->assertTrue($updated->effective_date_na);
        $this->assertTrue($updated->expiry_date_na);
        $this->assertNull($updated->effective_date);
        $this->assertNull($updated->expiry_date);
        $this->assertDatabaseHas('agreement_histories', [
            'agreement_id' => $drafting->id,
            'aksi' => 'FILL_DOC_NO',
            'catatan' => 'Document Number diisi/diperbarui oleh Bu Fajar ('.strtoupper($admin->kode_singkatan).'): 051.1',
        ]);

        // Non-privileged legacy user (ALL departments, sees non-drafting only) cannot view/update drafting.
        $this->expectException(AuthorizationException::class);
        app(UpdateAgreement::class)->execute($drafting, ['document_number' => '999'], $legacy);
    }

    public function test_status_transition_logs_labels_completion_date_and_clears_date_when_reopened(): void
    {
        Mail::fake();
        $user = $this->user();
        $agreement = $this->agreement($user);

        $completed = app(UpdateAgreement::class)->execute($agreement, [
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '15/03/2026',
        ], $user);

        $this->assertSame('SELESAI', $completed->status_proses);
        $this->assertSame('2026-03-15', $completed->tanggal_selesai);
        $this->assertDatabaseHas('agreement_histories', [
            'agreement_id' => $agreement->id,
            'aksi' => 'STATUS_SELESAI',
            'catatan' => 'Status changed from [Submission] to [Completed]. (Completion Date: 15 MAR 2026)',
        ]);

        $reopened = app(UpdateAgreement::class)->execute($completed, [
            'status_proses' => 'BERJALAN',
        ], $user);

        $this->assertSame('BERJALAN', $reopened->status_proses);
        $this->assertNull($reopened->tanggal_selesai);
        $this->assertDatabaseHas('agreement_histories', [
            'agreement_id' => $agreement->id,
            'aksi' => 'STATUS_BERJALAN',
            'catatan' => 'Status changed from [Completed] to [In Progress].',
        ]);
    }

    public function test_expiry_change_resets_notifications_and_deletes_email_logs(): void
    {
        Mail::fake();
        $user = $this->user();
        $sentAt = now()->subDay();
        $agreement = $this->agreement($user, [
            'expiry_date' => '2027-12-31',
            'notif_h90_sent_at' => $sentAt,
            'notif_h60_sent_at' => $sentAt,
            'notif_h30_sent_at' => $sentAt,
            'notif_h14_sent_at' => $sentAt,
            'notif_h7_sent_at' => $sentAt,
            'notif_h3_sent_at' => $sentAt,
            'notif_h1_sent_at' => $sentAt,
            'notif_h0_sent_at' => $sentAt,
        ]);
        EmailNotification::create([
            'agreement_id' => $agreement->id,
            'user_id' => $user->id,
            'recipient_email' => $user->email,
            'recipient_code' => 'TST',
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Subject',
            'body_html' => '<p>Body</p>',
            'status_kirim' => 'SENT_LARAVEL_MAIL',
        ]);

        // Unchanged expiry preserves notifications.
        $same = app(UpdateAgreement::class)->execute($agreement, [
            'expiry_date' => '31/12/2027',
            'note' => 'note changed',
        ], $user);
        $this->assertNotNull($same->notif_h90_sent_at);
        $this->assertDatabaseCount('email_notifications', 1);

        // Changed expiry resets every notif timestamp and deletes email logs.
        $changed = app(UpdateAgreement::class)->execute($same, [
            'expiry_date' => '30/06/2026',
        ], $user);
        foreach (['notif_h90_sent_at', 'notif_h60_sent_at', 'notif_h30_sent_at', 'notif_h14_sent_at', 'notif_h7_sent_at', 'notif_h3_sent_at', 'notif_h1_sent_at', 'notif_h0_sent_at'] as $col) {
            $this->assertNull($changed->{$col}, $col.' was not reset');
        }
        $this->assertDatabaseCount('email_notifications', 0);
    }

    public function test_drafting_invalid_dates_and_missing_customer_throw_validation_errors(): void
    {
        Mail::fake();
        $user = $this->user();
        $agreement = $this->agreement($user, [
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '052',
            'customer' => 'Customer',
            'product_description' => 'Product',
        ]);

        try {
            app(UpdateAgreement::class)->execute($agreement, [
                'customer' => 'Customer',
                'product_description' => 'Product',
                'requested_date' => 'bad-date',
            ], $user);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy.', $e->validator->errors()->all());
        }

        try {
            app(UpdateAgreement::class)->execute($agreement, [
                'customer' => '',
                'product_description' => 'Product',
            ], $user);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.', $e->validator->errors()->all());
        }
    }

    public function test_delete_and_bulk_delete_are_scope_limited_and_cascade_histories(): void
    {
        Mail::fake();
        $admin = $this->user();
        $legacy = $this->user('user', ['departemen_default' => 'MHO', 'allowed_departments' => 'MHO']);

        $own = $this->agreement($legacy, ['department' => 'MHO', 'created_by_code' => $legacy->kode_singkatan]);
        AgreementHistory::create([
            'agreement_id' => $own->id,
            'user_id' => $legacy->id,
            'kode_singkatan' => $legacy->kode_singkatan,
            'tanggal_input' => '2026-01-01',
            'catatan' => 'N/A',
            'aksi' => 'CREATE',
        ]);
        $otherDept = $this->agreement($admin, ['department' => 'LAC']);
        $sameDept = $this->agreement($admin, ['department' => 'MHO']);
        $drafting = $this->agreement($admin, ['doc_type' => 'DRAFTING_REVIEW', 'department' => 'MHO']);

        $deleted = app(BulkDeleteAgreements::class)->execute(
            [$own->id, $otherDept->id, $sameDept->id, $drafting->id, 999999, 'bad', -1],
            $legacy
        );

        $this->assertSame(2, $deleted);
        $this->assertDatabaseMissing('agreements', ['id' => $own->id]);
        $this->assertDatabaseMissing('agreement_histories', ['agreement_id' => $own->id]);
        $this->assertDatabaseHas('agreements', ['id' => $otherDept->id]);
        $this->assertDatabaseMissing('agreements', ['id' => $sameDept->id]);
        $this->assertDatabaseHas('agreements', ['id' => $drafting->id]);

        // Privileged deletes everything selected; empty selection returns 0.
        $this->assertSame(0, app(BulkDeleteAgreements::class)->execute([], $admin));
        $this->assertSame(2, app(BulkDeleteAgreements::class)->execute([$otherDept->id, $drafting->id], $admin));

        $single = $this->agreement($admin);
        app(DeleteAgreement::class)->execute($single);
        $this->assertDatabaseMissing('agreements', ['id' => $single->id]);
    }
}
