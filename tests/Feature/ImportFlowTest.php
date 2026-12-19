<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\User;
use App\Services\Import\ImportExecutor;
use App\Services\Import\ImportPreview;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = []): User
    {
        $n = User::count() + 1;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Import User '.$n,
            'kode_singkatan' => 'IMP'.$n,
            'email' => 'import'.$n.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function csvUpload(?string $content = null): UploadedFile
    {
        $content ??= "No.,Doc Type,Dept,Document Number,Customer,Product Description,Effective Date,Expiry Date,Status,Note\n"
            ."1,COOPERATION,MHO,015/PKS/RSCM/2026,RSUPN Cipto,Analyzer,15/01/2026,20/02/2026,On Process,Initial note\n";

        return UploadedFile::fake()->createWithContent('rows.csv', $content);
    }

    public function test_template_download_page_props_preview_and_clear(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin');

        $download = $this->actingAs($admin)->get('/import?download_template=COOPERATION');
        $download->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Medquest_Import_Template_COOPERATION.xlsx', (string) $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $download->headers->get('Cache-Control'));
        $this->assertStringStartsWith('PK', $download->getContent());

        $this->actingAs($admin)->get('/import')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Import/Index')
                ->has('importDepts')
                ->where('defaultImportDept', 'MHO')
                ->where('preview', []));

        $this->actingAs($admin)->post('/import/preview', [
            'excel_file' => $this->csvUpload(),
            'doc_type_mode' => 'AUTO',
            'default_dept' => 'MHO',
            'status_mode' => 'AUTO',
        ])->assertRedirect(route('import.index'))
            ->assertSessionHas('medquest_flash.type', 'success');

        $preview = session('medquest_import_preview');
        $this->assertSame('rows.csv', $preview['filename']);
        $this->assertCount(1, $preview['rows']);
        $this->assertSame('RSUPN Cipto', $preview['rows'][0]['customer']);
        $this->assertSame('2026-02-20', $preview['rows'][0]['expiry_date']);
        $this->assertArrayHasKey('summary', $preview);
        $this->assertArrayHasKey('skipped', $preview);
        $this->assertSame('MHO', $preview['options']['default_dept']);

        $this->actingAs($admin)->get('/import')
            ->assertInertia(fn ($page) => $page->has('preview.rows', 1));

        $this->actingAs($admin)->post('/import/clear-preview')
            ->assertRedirect(route('import.index'));
        $this->assertNull(session('medquest_import_preview'));
    }

    public function test_confirm_import_creates_records_with_overrides_history_and_numbering(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/import/preview', [
            'excel_file' => $this->csvUpload(),
            'doc_type_mode' => 'AUTO',
            'default_dept' => 'MHO',
            'status_mode' => 'AUTO',
        ])->assertRedirect(route('import.index'));

        $this->actingAs($admin)->post('/import/confirm', [
            'selected_rows' => [0],
            'row_doc_type' => [0 => 'COMPANY'],
            'row_department' => [0 => 'LAC'],
            'row_company' => [0 => 'Medquest Mitra Indonesia'],
            'row_status' => [0 => 'SELESAI'],
            'duplicate_mode' => 'skip',
        ])->assertRedirect(route('agreements.index'))
            ->assertSessionHas('medquest_flash.type', 'success');

        $agreement = Agreement::firstOrFail();
        $this->assertSame('COMPANY', $agreement->doc_type);
        $this->assertSame('LAC', $agreement->department);
        $this->assertSame('Medquest Mitra Indonesia', $agreement->company_name);
        $this->assertSame('SELESAI', $agreement->status_proses);
        $this->assertNotNull($agreement->tanggal_selesai);
        $this->assertSame(1, $agreement->no_urut_dokumen);
        $this->assertSame('015/PKS/RSCM/2026', $agreement->document_number);
        $this->assertSame('RSUPN Cipto', $agreement->customer);
        $this->assertSame('Analyzer', $agreement->document_title);
        $this->assertSame($admin->id, $agreement->created_by_user_id);
        $this->assertNotNull(Department::where('kode_dept', 'LAC')->first());

        $history = AgreementHistory::where('agreement_id', $agreement->id)->firstOrFail();
        $this->assertSame('CREATE', $history->aksi);
        $this->assertStringContainsString('Imported from Excel (rows.csv)', $history->catatan);
        $this->assertNull(session('medquest_import_preview'));
    }

    public function test_duplicate_modes_skip_update_and_insert(): void
    {
        $admin = $this->user('admin');
        $existing = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 10,
            'department' => 'MHO',
            'company_name' => 'Old Company',
            'document_number' => '015/PKS/RSCM/2026',
            'customer' => 'Old Customer',
            'product_description' => 'Old Product',
            'serial_number' => 'N/A',
            'note' => 'Old note',
            'created_by_user_id' => $admin->id,
            'created_by_code' => $admin->kode_singkatan,
            'created_by_log' => 'OLD',
            'expiry_date_na' => false,
        ]);

        $this->actingAs($admin)->post('/import/preview', [
            'excel_file' => $this->csvUpload(),
            'default_dept' => 'MHO',
        ]);
        $preview = session('medquest_import_preview');
        $this->assertSame($existing->id, $preview['rows'][0]['duplicate_id']);

        $this->actingAs($admin)->post('/import/confirm', [
            'selected_rows' => [0],
            'duplicate_mode' => 'skip',
        ])->assertRedirect(route('agreements.index'));
        $this->assertSame('Old Customer', $existing->fresh()->customer);

        $this->actingAs($admin)->post('/import/preview', [
            'excel_file' => $this->csvUpload(),
            'default_dept' => 'MHO',
        ]);
        $this->actingAs($admin)->post('/import/confirm', [
            'selected_rows' => [0],
            'duplicate_mode' => 'update',
        ])->assertRedirect(route('agreements.index'));
        $this->assertSame('RSUPN Cipto', $existing->fresh()->customer);
        $this->assertSame('BERJALAN', $existing->fresh()->status_proses);
        $this->assertTrue(AgreementHistory::where('agreement_id', $existing->id)->where('aksi', 'EDIT')->exists());

        $this->actingAs($admin)->post('/import/preview', [
            'excel_file' => $this->csvUpload(),
            'default_dept' => 'MHO',
        ]);
        $this->actingAs($admin)->post('/import/confirm', [
            'selected_rows' => [0],
            'duplicate_mode' => 'insert',
        ])->assertRedirect(route('agreements.index'));
        $this->assertSame(2, Agreement::count());
    }

    public function test_preview_and_executor_services_enforce_scope_and_are_callable_directly(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);

        $path = '/tmp/opencode/direct_import.csv';
        file_put_contents($path, "No.,Doc Type,Dept,Document Number,Customer,Product Description,Expiry Date,Status\n1,COOPERATION,GA,D-1,RS A,Produk,20/02/2026,On Process\n");

        $result = app(ImportPreview::class)->create($legacy, $path, 'direct.csv', 'AUTO', 'GA', 'AUTO');
        $this->assertTrue($result['ok']);
        $this->assertSame('MHO', $result['options']['default_dept']);
        $this->assertSame('MHO', $result['rows'][0]['department']);

        $confirmed = app(ImportExecutor::class)->confirm(
            $result,
            [0],
            [],
            'skip',
            $legacy,
        );
        $this->assertSame(1, $confirmed['imported']);
        $this->assertSame(0, $confirmed['updated']);
        $this->assertSame(0, $confirmed['skipped']);
        $this->assertSame('LEG', Agreement::firstOrFail()->created_by_code);
    }
}
