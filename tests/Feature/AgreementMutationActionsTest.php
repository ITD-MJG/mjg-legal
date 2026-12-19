<?php

namespace Tests\Feature;

use App\Actions\Agreements\AddDepartment;
use App\Actions\Agreements\AgreementFileStore;
use App\Actions\Agreements\FillDocumentNumber;
use App\Actions\Agreements\RecordAgreementNote;
use App\Actions\Agreements\UpdateDraftingDates;
use App\Actions\Agreements\UpdateProcessStatus;
use App\Http\Requests\Agreements\FillDocumentNumberRequest;
use App\Http\Requests\Agreements\StoreDepartmentRequest;
use App\Http\Requests\Agreements\StoreNoteRequest;
use App\Http\Requests\Agreements\UpdateDraftingDatesRequest;
use App\Http\Requests\Agreements\UpdateStatusRequest;
use App\Http\Requests\Agreements\UploadFileRequest;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\User;
use App\Services\Agreements\DateFormatter;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AgreementMutationActionsTest extends TestCase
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
            'nama_lengkap' => 'User '.$n,
            'kode_singkatan' => 'U'.$n,
            'email' => 'user'.$n.'@example.test',
            'password' => 'password',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role === 'superadmin' ? 'superadmin' : $role,
            'status' => 'approved',
        ], $overrides));

        $user->assignRole($role);

        return $user->fresh();
    }

    private function agreement(array $overrides = []): Agreement
    {
        $creator = $overrides['creator'] ?? $this->user('admin');
        unset($overrides['creator']);

        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 1,
            'department' => 'MHO',
            'document_number' => 'DOC-001',
            'customer' => 'Customer A',
            'product_description' => 'Product A',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date' => '2027-12-31',
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => $creator->kode_singkatan,
            'created_by_log' => strtoupper($creator->kode_singkatan).', 01 JAN 2026',
        ], $overrides));
    }

    private function validate($request, User $user): void
    {
        $request->setUserResolver(fn () => $user);
        $validator = Validator::make($request->all(), $request->rules(), $request->messages());
        $request->withValidator($validator);
        $validator->validate();
    }

    public function test_record_note_builds_note_updates_expiry_and_logs_history(): void
    {
        $user = $this->user('admin', ['kode_singkatan' => 'ABC']);
        $agreement = $this->agreement([
            'expiry_date' => '2027-12-31',
            'notif_h90_sent_at' => now(),
            'notif_h0_sent_at' => '2026-01-01 10:00:00',
        ]);

        app(RecordAgreementNote::class)->execute($agreement, [
            'catatan_baru' => 'Follow up contract',
            'tanggal_input' => '15/01/2026',
            'new_expiry_date' => '20/02/2027',
        ], $user);

        $agreement->refresh();
        $this->assertSame("15 JAN 2026 :\nFollow up contract", $agreement->note);
        $this->assertSame('2027-02-20', $agreement->expiry_date);
        $this->assertFalse($agreement->expiry_date_na);
        $this->assertNull($agreement->notif_h90_sent_at);
        $this->assertNotNull($agreement->notif_h0_sent_at);
        $this->assertStringContainsString('ABC, 15 JAN 2026', $agreement->created_by_log);

        $history = AgreementHistory::where('agreement_id', $agreement->id)->firstOrFail();
        $this->assertSame('ADD_NOTE', $history->aksi);
        $this->assertSame('Follow up contract', $history->catatan);
        $this->assertSame('2026-01-15', $history->tanggal_input);
    }

    public function test_record_note_appends_to_existing_note_and_rejects_invalid_expiry(): void
    {
        $user = $this->user();
        $agreement = $this->agreement(['note' => "01 JAN 2026 :\nOld note"]);

        app(RecordAgreementNote::class)->execute($agreement, [
            'catatan_baru' => 'New note',
            'tanggal_input' => '02/01/2026',
        ], $user);

        $this->assertSame("01 JAN 2026 :\nOld note\n02 JAN 2026 :\nNew note", $agreement->fresh()->note);

        try {
            app(RecordAgreementNote::class)->execute($agreement, [
                'catatan_baru' => 'Bad expiry',
                'tanggal_input' => '02/01/2026',
                'new_expiry_date' => '31/02/2026',
            ], $user);
            $this->fail('Expected validation exception');
        } catch (ValidationException $e) {
            $this->assertSame('Invalid New Expiry Date format. Please use dd/mm/yyyy.', $e->validator->errors()->first('new_expiry_date'));
        }
    }

    public function test_note_actions_and_requests_deny_out_of_scope_legacy_user(): void
    {
        $owner = $this->user('admin');
        $agreement = $this->agreement(['creator' => $owner, 'department' => 'MHO']);
        $user = $this->user('user', ['kode_singkatan' => 'LEGX', 'departemen_default' => 'GA', 'allowed_departments' => 'GA']);

        $this->expectException(AuthorizationException::class);
        app(RecordAgreementNote::class)->execute($agreement, ['catatan_baru' => 'x', 'tanggal_input' => '01/01/2026'], $user);
    }

    public function test_update_process_status_sets_completion_date_and_logs_status_history(): void
    {
        $user = $this->user('admin', ['kode_singkatan' => 'XYZ']);
        $agreement = $this->agreement();

        app(UpdateProcessStatus::class)->execute($agreement, [
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '20/03/2026',
            'catatan_status' => 'Signed by both parties',
        ], $user);

        $agreement->refresh();
        $this->assertSame('SELESAI', $agreement->status_proses);
        $this->assertSame('2026-03-20', $agreement->tanggal_selesai);

        $history = AgreementHistory::where('agreement_id', $agreement->id)->firstOrFail();
        $this->assertSame('STATUS_SELESAI', $history->aksi);
        $this->assertSame("Status changed from [Submission] to [Completed]. (Completion Date: 20 MAR 2026)\nNote: Signed by both parties", $history->catatan);

        app(UpdateProcessStatus::class)->execute($agreement, [
            'status_proses' => 'BERJALAN',
            'tanggal_selesai' => '20/03/2026',
        ], $user);

        $agreement->refresh();
        $this->assertSame('BERJALAN', $agreement->status_proses);
        $this->assertNull($agreement->tanggal_selesai);
        $latest = AgreementHistory::where('agreement_id', $agreement->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame('STATUS_BERJALAN', $latest->aksi);
        $this->assertSame('Status changed from [Completed] to [In Progress].', $latest->catatan);

        app(UpdateProcessStatus::class)->execute($agreement, ['status_proses' => 'SELESAI'], $user);
        $this->assertSame(now()->toDateString(), $agreement->fresh()->tanggal_selesai);
    }

    public function test_process_status_falls_back_for_disallowed_status_and_denies_out_of_scope(): void
    {
        $owner = $this->user('superadmin');
        $agreement = $this->agreement(['creator' => $owner]);
        $admin = $this->user('admin');

        app(UpdateProcessStatus::class)->execute($agreement, ['status_proses' => 'CANCELED'], $admin);
        $this->assertSame('PENGAJUAN', $agreement->fresh()->status_proses);

        $drafting = $this->agreement(['creator' => $owner, 'doc_type' => 'DRAFTING_REVIEW', 'document_number' => '', 'expiry_date_na' => true, 'expiry_date' => null]);
        app(UpdateProcessStatus::class)->execute($drafting, ['status_proses' => 'CANCELED'], $admin);
        $this->assertSame('CANCELED', $drafting->fresh()->status_proses);

        $legacy = $this->user('user', ['kode_singkatan' => 'LEGZ', 'departemen_default' => 'GA', 'allowed_departments' => 'GA']);
        $this->expectException(AuthorizationException::class);
        app(UpdateProcessStatus::class)->execute($agreement, ['status_proses' => 'BERJALAN'], $legacy);
    }

    public function test_update_drafting_dates_handles_na_multiline_and_rejects_invalid_date(): void
    {
        $user = $this->user('admin', ['kode_singkatan' => 'DR1']);
        $agreement = $this->agreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '051',
            'expiry_date_na' => true,
            'expiry_date' => null,
        ]);

        app(UpdateDraftingDates::class)->execute($agreement, [
            'requested_date' => '15/01/2026',
            'requested_date_na' => '1',
            'review_sent_1' => "15/01/2026\n16/01/2026",
            'review_received_1' => 'N/A',
            'approval_print_date_na' => '1',
        ], $user);

        $agreement->refresh();
        $this->assertSame('N/A', $agreement->requested_date);
        $this->assertSame("2026-01-15\n2026-01-16", $agreement->review_sent_1);
        $this->assertSame('N/A', $agreement->review_received_1);
        $this->assertSame('N/A', $agreement->approval_print_date);
        $this->assertNull($agreement->form_of_agreement);

        $history = AgreementHistory::where('agreement_id', $agreement->id)->firstOrFail();
        $this->assertSame('UPDATE_DATES', $history->aksi);
        $this->assertSame('Review / Approval / Archive dates updated by DR1.', $history->catatan);

        try {
            app(UpdateDraftingDates::class)->execute($agreement, ['requested_date' => '99/99/2026'], $user);
            $this->fail('Expected validation exception');
        } catch (ValidationException $e) {
            $this->assertSame('Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy (one per line).', $e->validator->errors()->first('requested_date'));
        }

        $nonDrafting = $this->agreement(['creator' => $user]);
        $this->expectException(AuthorizationException::class);
        app(UpdateDraftingDates::class)->execute($nonDrafting, ['requested_date' => '15/01/2026'], $user);
    }

    public function test_fill_document_number_requires_privilege_appends_stamp_once_and_logs_history(): void
    {
        $admin = $this->user('admin', ['kode_singkatan' => 'ADM']);
        $agreement = $this->agreement([
            'creator' => $admin,
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => '',
            'created_by_log' => '',
            'expiry_date_na' => true,
            'expiry_date' => null,
        ]);

        app(FillDocumentNumber::class)->execute($agreement, '051.1', $admin);

        $stamp = app(DateFormatter::class)->createdByStamp('ADM', date('Y-m-d'));
        $agreement->refresh();
        $this->assertSame('051.1', $agreement->document_number);
        $this->assertSame($stamp, trim($agreement->created_by_log));

        app(FillDocumentNumber::class)->execute($agreement, '051.2', $admin);
        $this->assertSame($stamp, trim($agreement->fresh()->created_by_log));

        $histories = AgreementHistory::where('agreement_id', $agreement->id)->orderBy('id')->get();
        $this->assertCount(2, $histories);
        $this->assertSame('FILL_DOC_NO', $histories[0]->aksi);
        $this->assertSame('Document Number diisi oleh Bu Fajar (ADM): 051.1', $histories[0]->catatan);
        $this->assertSame('Document Number diisi oleh Bu Fajar (ADM): 051.2', $histories[1]->catatan);

        $superadmin = $this->user('superadmin');
        app(FillDocumentNumber::class)->execute($agreement, '051.3', $superadmin);
        $this->assertSame('051.3', $agreement->fresh()->document_number);

        $legacy = $this->user('user');
        $this->expectException(AuthorizationException::class);
        app(FillDocumentNumber::class)->execute($agreement, '051.4', $legacy);
    }

    public function test_fill_document_number_rejects_empty_number(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement(['creator' => $admin, 'doc_type' => 'DRAFTING_REVIEW', 'document_number' => '', 'expiry_date_na' => true, 'expiry_date' => null]);

        try {
            app(FillDocumentNumber::class)->execute($agreement, '  ', $admin);
            $this->fail('Expected validation exception');
        } catch (ValidationException $e) {
            $this->assertSame('Please enter a valid Document Number.', $e->validator->errors()->first('document_number'));
        }
    }

    public function test_add_department_sanitizes_and_creates_once(): void
    {
        $first = app(AddDepartment::class)->execute(' new dept! ', ' New Division ');
        $this->assertSame('NEWDEPT', $first->kode_dept);
        $this->assertSame('New Division', $first->nama_dept);
        $this->assertSame(1, Department::where('kode_dept', 'NEWDEPT')->count());

        $again = app(AddDepartment::class)->execute('newdept', 'Other Name');
        $this->assertSame($first->id, $again->id);
        $this->assertSame('New Division', $again->nama_dept);
    }

    public function test_requests_authorize_policy_rules_and_upload_rejects_bad_extension(): void
    {
        $admin = $this->user('admin');
        $legacy = $this->user('user', ['kode_singkatan' => 'LEGQ', 'departemen_default' => 'GA', 'allowed_departments' => 'GA']);
        $agreement = $this->agreement(['creator' => $admin, 'department' => 'MHO']);

        $note = StoreNoteRequest::create('/agreements/'.$agreement->id.'/notes', 'POST', ['catatan_baru' => 'Hi']);
        $note->setRouteResolver(fn () => new class($agreement)
        {
            public function __construct(private $agreement) {}

            public function parameter(string $key)
            {
                return $key === 'agreement' ? $this->agreement : null;
            }
        });
        $note->setUserResolver(fn () => $admin);
        $this->assertTrue($note->authorize());

        $status = UpdateStatusRequest::create('/agreements/'.$agreement->id.'/status', 'POST', ['status_proses' => 'BERJALAN']);
        $status->setRouteResolver(fn () => new class($agreement)
        {
            public function __construct(private $agreement) {}

            public function parameter(string $key)
            {
                return $key === 'agreement' ? $this->agreement : null;
            }
        });
        $status->setUserResolver(fn () => $legacy);
        $this->assertFalse($status->authorize());

        $upload = UploadFileRequest::create('/agreements/'.$agreement->id.'/file', 'POST', ['file_dokumen' => UploadedFile::fake()->create('bad.exe', 1)]);
        $upload->setRouteResolver(fn () => new class($agreement)
        {
            public function __construct(private $agreement) {}

            public function parameter(string $key)
            {
                return $key === 'agreement' ? $this->agreement : null;
            }
        });
        $upload->setUserResolver(fn () => $admin);
        $this->assertTrue($upload->authorize());
        $validator = Validator::make($upload->all(), $upload->rules(), $upload->messages());
        $this->assertTrue($validator->fails());
        $this->assertSame('File format must be PDF, JPG, PNG, Word, or Excel.', $validator->errors()->first('file_dokumen'));

        $file = UploadedFile::fake()->create('ok.pdf', 1);
        app(AgreementFileStore::class)->store($agreement, $file);
        $this->assertStringStartsWith('doc_'.$agreement->id.'_', $agreement->fresh()->file_attachment);

        $dept = StoreDepartmentRequest::create('/departments', 'POST', ['kode_dept' => 'NEW', 'nama_dept' => 'New']);
        $dept->setUserResolver(fn () => $legacy);
        $this->assertFalse($dept->authorize());

        $fill = FillDocumentNumberRequest::create('/agreements/'.$agreement->id.'/document-number', 'POST', ['document_number' => 'X']);
        $fill->setUserResolver(fn () => $legacy);
        $this->assertFalse($fill->authorize());

        $dates = UpdateDraftingDatesRequest::create('/agreements/'.$agreement->id.'/drafting-dates', 'POST', ['requested_date' => '01/01/2026']);
        $dates->setRouteResolver(fn () => new class($agreement)
        {
            public function __construct(private $agreement) {}

            public function parameter(string $key)
            {
                return $key === 'agreement' ? $this->agreement : null;
            }
        });
        $dates->setUserResolver(fn () => $admin);
        $this->assertFalse($dates->authorize());
    }
}
