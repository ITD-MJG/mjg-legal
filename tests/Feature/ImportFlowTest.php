<?php

namespace Tests\Feature;

use App\Livewire\Import\Index as ImportIndex;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Import\ImportExecutor;
use App\Services\Import\ImportPreview;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class ImportFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = [], bool $assignRole = true): User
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
        if ($assignRole) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function csvUpload(?string $content = null): UploadedFile
    {
        $content ??= "No.,Doc Type,Dept,Document Number,Customer,Product Description,Effective Date,Expiry Date,Status,Note\n"
            ."1,COOPERATION,MHO,015/PKS/RSCM/2026,RSUPN Cipto,Analyzer,15/01/2026,20/02/2026,On Process,Initial note\n";

        return UploadedFile::fake()->createWithContent('rows.csv', $content);
    }

    private function previewViaLivewire(User $user, array $overrides = [])
    {
        $component = Livewire::actingAs($user)->test(ImportIndex::class);
        foreach (array_merge([
            'excel_file' => $this->csvUpload(),
            'doc_type_mode' => 'AUTO',
            'default_dept' => 'MHO',
            'status_mode' => 'AUTO',
        ], $overrides) as $key => $value) {
            $component->set($key, $value);
        }

        return $component->call('preview');
    }

    private function confirmViaLivewire(User $user, array $properties = [])
    {
        $component = Livewire::actingAs($user)->test(ImportIndex::class);
        foreach ($properties as $key => $value) {
            $component->set($key, $value);
        }

        return $component->call('confirm');
    }

    public function test_template_download_headers_invalid_type_and_permission(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin');
        $legacy = $this->user('user', [
            'kode_singkatan' => 'IMPLEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $noImport = $this->user('user', [], false);

        $download = $this->actingAs($admin)->get('/import?download_template=COOPERATION');
        $download->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Medquest_Import_Template_COOPERATION.xlsx', (string) $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $download->headers->get('Cache-Control'));
        $this->assertStringStartsWith('PK', $download->getContent());

        $invalid = $this->actingAs($admin)->get('/import?download_template=NOT_A_TEMPLATE');
        $invalid->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Medquest_Import_Template_ALL.xlsx', (string) $invalid->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $invalid->getContent());

        DocumentType::create(['code' => 'NDA', 'title' => 'Non-Disclosure Agreement', 'is_active' => true]);
        $custom = $this->actingAs($admin)->get('/import?download_template=NDA');
        $custom->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Medquest_Import_Template_ALL.xlsx', (string) $custom->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $custom->getContent());

        $this->actingAs($legacy)->get('/import?download_template=DRAFTING_REVIEW')
            ->assertRedirect(route('import.index'))
            ->assertSessionHas('toasts.0.category', 'error');

        $this->actingAs($noImport)->get('/import')
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('toasts.0.category', 'error');
        $this->actingAs($noImport)->get('/import?download_template=ALL')
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('toasts.0.category', 'error');
    }

    public function test_page_renders_livewire_with_departments_default_and_preview_clear(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/import')
            ->assertOk()
            ->assertSeeLivewire(ImportIndex::class)
            ->assertSee('Import Excel');

        $component = Livewire::actingAs($admin)->test(ImportIndex::class);
        $component->assertViewHas('importDepts', fn ($depts) => collect($depts)->contains('kode_dept', 'MHO'))
            ->assertViewHas('defaultImportDept', 'MHO')
            ->assertViewHas('preview', fn ($preview) => empty($preview));

        $this->previewViaLivewire($admin)
            ->assertRedirect(route('import.index'))
            ->assertSessionHas('toasts.0.category', 'success');

        $preview = session('medquest_import_preview');
        $this->assertSame('rows.csv', $preview['filename']);
        $this->assertCount(1, $preview['rows']);
        $this->assertSame('RSUPN Cipto', $preview['rows'][0]['customer']);
        $this->assertSame('2026-02-20', $preview['rows'][0]['expiry_date']);
        $this->assertArrayHasKey('summary', $preview);
        $this->assertArrayHasKey('skipped', $preview);
        $this->assertSame('MHO', $preview['options']['default_dept']);

        $loaded = Livewire::actingAs($admin)->test(ImportIndex::class);
        $loaded->assertViewHas('preview', fn ($preview) => count($preview['rows'] ?? []) === 1)
            ->assertSee('RSUPN Cipto');

        $this->actingAs($admin)->get('/import')
            ->assertOk()
            ->assertSeeLivewire(ImportIndex::class)
            ->assertSee('RSUPN Cipto');

        Livewire::actingAs($admin)->test(ImportIndex::class)
            ->call('clearPreview')
            ->assertRedirect(route('import.index'));
        $this->assertNull(session('medquest_import_preview'));
    }

    public function test_preview_rejects_invalid_uploads_and_confirm_requires_selection(): void
    {
        $admin = $this->user('admin');

        $this->previewViaLivewire($admin, [
            'excel_file' => UploadedFile::fake()->createWithContent('notes.txt', 'not a spreadsheet'),
        ])->assertRedirect(route('import.index'))
            ->assertSessionHas('toasts.0.category', 'error');
        $this->assertNull(session('medquest_import_preview'));

        $this->previewViaLivewire($admin)->assertRedirect(route('import.index'));
        $this->assertNotNull(session('medquest_import_preview'));

        $this->confirmViaLivewire($admin, [
            'selected' => [0 => false],
        ])->assertRedirect(route('import.index'))
            ->assertSessionHas('toasts.0.category', 'error');
        $this->assertSame(0, Agreement::count());
        $this->assertNotNull(session('medquest_import_preview'));
    }

    public function test_confirm_import_creates_records_with_overrides_history_and_numbering(): void
    {
        $admin = $this->user('admin');

        $this->previewViaLivewire($admin)->assertRedirect(route('import.index'));

        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'rowDocType' => [0 => 'COMPANY'],
            'rowDept' => [0 => 'LAC'],
            'rowCompany' => [0 => 'Medquest Mitra Indonesia'],
            'rowStatus' => [0 => 'SELESAI'],
            'duplicateMode' => 'skip',
        ])->assertRedirect(route('documents.index'))
            ->assertSessionHas('toasts.0.category', 'success');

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

        $this->previewViaLivewire($admin);
        $preview = session('medquest_import_preview');
        $this->assertSame($existing->id, $preview['rows'][0]['duplicate_id']);

        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'duplicateMode' => 'skip',
        ])->assertRedirect(route('documents.index'));
        $this->assertSame('Old Customer', $existing->fresh()->customer);

        $this->previewViaLivewire($admin);
        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'duplicateMode' => 'update',
        ])->assertRedirect(route('documents.index'));
        $this->assertSame('RSUPN Cipto', $existing->fresh()->customer);
        $this->assertSame('BERJALAN', $existing->fresh()->status_proses);
        $this->assertTrue(AgreementHistory::where('agreement_id', $existing->id)->where('aksi', 'EDIT')->exists());

        $this->previewViaLivewire($admin);
        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'duplicateMode' => 'insert',
        ])->assertRedirect(route('documents.index'));
        $this->assertSame(2, Agreement::count());
    }

    public function test_custom_active_document_type_can_be_forced_previewed_and_confirmed(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        DocumentType::create(['code' => 'NDA', 'title' => 'Non-Disclosure Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'OLD_TYPE', 'title' => 'Inactive Type', 'is_active' => false]);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/import')
            ->assertOk()
            ->assertSee('Non-Disclosure Agreement');

        $component = Livewire::actingAs($admin)->test(ImportIndex::class);
        $component->assertViewHas('documentTypes', function ($types) {
            $codes = collect($types)->pluck('code')->all();

            return in_array('NDA', $codes, true) && ! in_array('OLD_TYPE', $codes, true);
        });

        $this->previewViaLivewire($admin, ['doc_type_mode' => 'OLD_TYPE'])->assertRedirect(route('import.index'));
        $fallbackPreview = session('medquest_import_preview');
        $this->assertSame('AUTO', $fallbackPreview['options']['doc_type_mode']);
        $this->assertSame('COOPERATION', $fallbackPreview['rows'][0]['doc_type']);

        $this->previewViaLivewire($admin, ['doc_type_mode' => 'NDA'])->assertRedirect(route('import.index'));
        $preview = session('medquest_import_preview');
        $this->assertSame('NDA', $preview['options']['doc_type_mode']);
        $this->assertSame('NDA', $preview['rows'][0]['doc_type']);

        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'rowDocType' => [0 => 'NDA'],
            'duplicateMode' => 'skip',
        ])->assertRedirect(route('documents.index'));

        $agreement = Agreement::firstOrFail();
        $this->assertSame('NDA', $agreement->doc_type);
        $this->assertSame('RSUPN Cipto', $agreement->customer);
    }

    public function test_custom_active_document_type_with_non_alphanumeric_code_is_forced_through_mapping_and_import(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        DocumentType::create(['code' => 'NDA 2026', 'title' => 'NDA 2026 Agreement', 'is_active' => true]);
        $admin = $this->user('admin');

        $component = Livewire::actingAs($admin)->test(ImportIndex::class);
        $component->assertViewHas('documentTypes', fn ($types) => collect($types)->contains(fn ($type) => $type['code'] === 'NDA 2026' && $type['title'] === 'NDA 2026 Agreement'));

        $this->previewViaLivewire($admin, ['doc_type_mode' => 'NDA 2026'])->assertRedirect(route('import.index'));
        $preview = session('medquest_import_preview');
        $this->assertSame('NDA 2026', $preview['options']['doc_type_mode']);
        $this->assertSame('NDA 2026', $preview['rows'][0]['doc_type']);

        $this->confirmViaLivewire($admin, [
            'selected' => [0 => true],
            'rowDocType' => [0 => 'NDA 2026'],
            'duplicateMode' => 'skip',
        ])->assertRedirect(route('documents.index'));

        $this->assertSame('NDA 2026', Agreement::firstOrFail()->doc_type);
    }

    public function test_mutation_routes_are_removed_and_page_route_is_get_only(): void
    {
        $this->assertTrue(Route::has('import.index'));
        $this->assertFalse(Route::has('import.preview'));
        $this->assertFalse(Route::has('import.confirm'));
        $this->assertFalse(Route::has('import.clear'));

        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => $route->uri() === 'import');
        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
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
