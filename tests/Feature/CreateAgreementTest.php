<?php

namespace Tests\Feature;

use App\Actions\Agreements\CreateAgreement;
use App\Http\Requests\Agreements\StoreAgreementRequest;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateAgreementTest extends TestCase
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
            'kode_singkatan' => strtoupper($role[0]).$n.'U'.substr(md5((string) $n), 0, 2),
            'email' => strtolower($role).$n.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function validatePayload(array $payload, ?User $user = null): void
    {
        $request = StoreAgreementRequest::create('/agreements', 'POST', $payload);
        if ($user) {
            $request->setUserResolver(fn () => $user);
        }
        $validator = Validator::make($payload, $request->rules(), $request->messages());
        $request->withValidator($validator);
        $validator->validate();
    }

    public function test_cooperation_validation_messages_and_invalid_dates(): void
    {
        try {
            $this->validatePayload(['doc_type' => 'COOPERATION', 'department' => 'MHO', 'customer' => '']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(
                'For Log of Cooperation Agreement, please complete Document Number, Customer, Product Description, and Expiry Date.',
                implode(' ', $e->errors()['cooperation'] ?? $e->validator->errors()->all())
            );
        }

        foreach ([
            ['doc_type' => 'COOPERATION', 'department' => 'MHO', 'document_number' => '001', 'customer' => 'C', 'product_description' => 'P', 'expiry_date' => '31/02/2026'],
            ['doc_type' => 'COOPERATION', 'department' => 'MHO', 'document_number' => '001', 'customer' => 'C', 'product_description' => 'P', 'effective_date' => 'not-a-date'],
        ] as $payload) {
            try {
                $this->validatePayload($payload);
                $this->fail('Expected ValidationException');
            } catch (ValidationException $e) {
                $this->assertContains('Invalid date format. Please use dd/mm/yyyy.', $e->validator->errors()->all());
            }
        }
    }

    public function test_company_and_principal_derivation_and_validation(): void
    {
        $action = app(CreateAgreement::class);
        $user = $this->user();

        $company = $action->execute([
            'doc_type' => 'COMPANY',
            'department' => 'lac',
            'document_title' => 'Distribution License',
            'issued_by' => 'Ministry of Health',
        ], $user);

        $this->assertSame('COMPANY', $company->doc_type);
        $this->assertSame('LAC', $company->department);
        $this->assertSame('Ministry of Health', $company->customer);
        $this->assertSame('Distribution License', $company->product_description);
        $this->assertSame('N/A', $company->document_number);
        $this->assertSame(185, $company->no_urut_dokumen);

        try {
            $this->validatePayload(['doc_type' => 'COMPANY', 'department' => 'LAC', 'document_title' => '', 'issued_by' => '']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('For Original Company Document, please complete Document Title and Issued By.', $e->validator->errors()->all());
        }

        $principal = $action->execute([
            'doc_type' => 'PRINCIPAL',
            'department' => 'RA',
            'document_title' => 'Principal Deal',
            'issued_by' => 'Supplier',
            'principal_name' => 'Principal Co',
            'status_proses' => 'SELESAI',
            'tanggal_input' => '15/01/2026',
            'note' => 'Follow up',
            'prefix_date_note' => '1',
        ], $user);

        $this->assertSame('Principal Co', $principal->customer);
        $this->assertSame('Principal Deal', $principal->product_description);
        $this->assertSame('SELESAI', $principal->status_proses);
        $this->assertNotEmpty($principal->tanggal_selesai);
        $this->assertSame("15 JAN 2026 :\nFollow up", $principal->note);
        $this->assertStringContainsString(', 15 JAN 2026', $principal->created_by_log);
        $this->assertSame('2026-01-15', AgreementHistory::where('agreement_id', $principal->id)->first()->tanggal_input);

        try {
            $this->validatePayload(['doc_type' => 'PRINCIPAL', 'department' => 'RA', 'document_title' => 'T', 'issued_by' => 'I']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('For Log of Principal Document, please complete Document Title, Issued By, and Principal.', $e->validator->errors()->all());
        }
    }

    public function test_drafting_allows_blank_document_number_history_and_forced_na(): void
    {
        $user = $this->user();
        $parent = Agreement::create([
            'doc_type' => 'DRAFTING_REVIEW',
            'no_urut_dokumen' => 1,
            'department' => 'LAC',
            'document_number' => '051',
            'customer' => 'Parent Co',
            'product_description' => 'Parent Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => $user->id,
            'created_by_code' => $user->kode_singkatan,
            'created_by_log' => 'ADMIN, 01 JAN 2026',
        ]);

        $child = app(CreateAgreement::class)->execute([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'customer' => 'PT Saba',
            'product_description' => 'HISCL 5000',
            'form_of_agreement' => 'KSO',
            'requested_date' => '15/01/2026',
            'review_sent_1_na' => '1',
            'parent_agreement_id' => $parent->id,
            'effective_date' => '01/01/2026',
            'expiry_date' => '01/01/2027',
            'status_proses' => 'CANCELED',
        ], $user);

        $this->assertSame('', $child->document_number);
        $this->assertSame($parent->id, $child->parent_agreement_id);
        $this->assertTrue($child->effective_date_na);
        $this->assertNull($child->effective_date);
        $this->assertTrue($child->expiry_date_na);
        $this->assertNull($child->expiry_date);
        $this->assertSame('2026-01-15', $child->requested_date);
        $this->assertSame('N/A', $child->review_sent_1);
        $history = AgreementHistory::where('agreement_id', $child->id)->first();
        $this->assertStringContainsString('[Submitted by '.strtoupper($user->kode_singkatan).' — Menunggu pengisian Document Number oleh Bu Fajar (Superadmin)]', $history->catatan);
        $this->assertSame('CANCELED', $child->status_proses);

        $legacy = $this->user('user');
        $this->assertFalse($legacy->can('create', [Agreement::class, DocumentType::DRAFTING_REVIEW]));
        $this->assertTrue($user->can('create', [Agreement::class, DocumentType::DRAFTING_REVIEW]));

        try {
            $this->validatePayload(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'MBB', 'customer' => '', 'product_description' => '']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.', $e->validator->errors()->all());
        }

        $this->expectException(AuthorizationException::class);
        app(CreateAgreement::class)->execute([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'customer' => 'X',
            'product_description' => 'Y',
        ], $legacy);
    }

    public function test_defaults_override_upload_and_immediate_milestone_notification(): void
    {
        Mail::fake();
        $user = $this->user();
        $file = UploadedFile::fake()->create('contract.pdf', 20, 'application/pdf');

        $agreement = app(CreateAgreement::class)->execute([
            'doc_type' => 'COOPERATION',
            'department' => 'OTHER',
            'custom_dept' => 'new-dept!',
            'no_urut_dokumen' => 999,
            'document_number' => '010/PKS/TEST/2026',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'expiry_date' => now()->addDays(20)->format('Y-m-d'),
            'note' => 'N/A',
            'file_dokumen' => $file,
        ], $user, $file);

        $this->assertSame(999, $agreement->no_urut_dokumen);
        $this->assertSame('NEW-DEPT', $agreement->department);
        $this->assertNotNull($agreement->file_attachment);
        $this->assertMatchesRegularExpression('/^doc_'.$agreement->id.'_\d+\.pdf$/', $agreement->file_attachment);
        $this->assertFileExists(public_path('assets/uploads/'.$agreement->file_attachment));
        $this->assertSame('N/A', $agreement->note);
        $this->assertSame(1, EmailNotification::where('agreement_id', $agreement->id)->count());
        $this->assertNotNull($agreement->fresh()->notif_h30_sent_at);
        @unlink(public_path('assets/uploads/'.$agreement->file_attachment));
    }

    public function test_due_notification_not_sent_for_completed_or_cancelled(): void
    {
        Mail::fake();
        $user = $this->user();
        $action = app(CreateAgreement::class);

        $done = $action->execute([
            'doc_type' => 'COOPERATION',
            'department' => 'MHO',
            'document_number' => '011',
            'customer' => 'C',
            'product_description' => 'P',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '20/02/2026',
        ], $user);

        $this->assertSame('2026-02-20', $done->tanggal_selesai);
        $this->assertSame(0, EmailNotification::where('agreement_id', $done->id)->count());
        $this->assertNull($done->notif_h3_sent_at);
    }
    public function test_custom_active_type_passes_validation_and_uses_standard_workflow(): void
    {
        $admin = $this->user();
        $legacy = $this->user('user');

        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Type', 'is_active' => false]);

        $payload = [
            'doc_type' => 'LICENSE',
            'department' => 'LAC',
            'document_number' => 'LIC-001',
            'customer' => 'License Customer',
            'product_description' => 'License Product',
            'effective_date_na' => '1',
            'expiry_date_na' => '1',
        ];
        $this->validatePayload($payload);

        $this->assertTrue($legacy->can('create', [Agreement::class, 'LICENSE']));
        $this->assertFalse($legacy->can('create', [Agreement::class, DocumentType::DRAFTING_REVIEW]));

        $agreement = app(CreateAgreement::class)->execute($payload, $admin);
        $this->assertSame('LICENSE', $agreement->doc_type);
        $this->assertSame('LIC-001', $agreement->document_number);
        $this->assertSame(1, $agreement->no_urut_dokumen);
        $this->assertSame('PENGAJUAN', $agreement->status_proses);

        $second = app(CreateAgreement::class)->execute(array_merge($payload, [
            'document_number' => 'LIC-002',
            'customer' => 'Second Customer',
        ]), $admin);
        $this->assertSame(2, $second->no_urut_dokumen);

        $canceledAttempt = app(CreateAgreement::class)->execute(array_merge($payload, [
            'document_number' => 'LIC-003',
            'customer' => 'Canceled Attempt',
            'status_proses' => 'CANCELED',
        ]), $admin);
        $this->assertSame('PENGAJUAN', $canceledAttempt->status_proses);

        foreach (['RETIRED', 'UNKNOWN_TYPE'] as $invalidType) {
            try {
                $this->validatePayload(['doc_type' => $invalidType]);
                $this->fail('Expected ValidationException for '.$invalidType);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('doc_type', $e->errors());
            }
        }
    }

}
