<?php

namespace Tests\Feature;

use App\Livewire\Export\Index as ExportIndex;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class ExportFlowTest extends TestCase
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
            'nama_lengkap' => 'Export User '.$n,
            'kode_singkatan' => 'EXP'.$n,
            'email' => 'export'.$n.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function agreement(array $overrides = []): Agreement
    {
        static $n = 0;
        $n++;

        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'BERJALAN',
            'no_urut_dokumen' => 730 + $n,
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'document_number' => 'DOC-'.$n,
            'document_title' => 'Title '.$n,
            'customer' => 'Customer '.$n,
            'product_description' => 'Product '.$n,
            'serial_number' => 'SN-'.$n,
            'effective_date' => date('Y-m-d'),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+20 days')),
            'expiry_date_na' => false,
            'note' => 'Note',
            'created_by_user_id' => 1,
            'created_by_code' => 'ADM',
            'created_by_log' => 'ADM, 15 JAN 2026',
        ], $overrides));
    }

    private function exportComponent(User $user, array $query = [])
    {
        return Livewire::actingAs($user)
            ->withQueryParams($query)
            ->test(ExportIndex::class);
    }

    public function test_export_page_props_and_xlsx_download(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin');
        $agr = $this->agreement();

        $this->actingAs($admin)->get('/export')
            ->assertOk()
            ->assertSeeLivewire(ExportIndex::class)
            ->assertSee('Export Documents');

        $component = $this->exportComponent($admin);
        $component->assertSet('datasetMode', 'agreements');

        $dataset = $component->viewData('dataset');
        $this->assertSame('MEDQUEST LEGAL DOCUMENTS LIST', $dataset['title']);
        $this->assertSame('No.', $dataset['columns'][0]['label']);

        $filters = $component->viewData('filters');
        $this->assertSame('ALL', $filters['selectedDept']);
        $this->assertSame('ALL', $filters['selectedDocType']);

        $component->assertViewHas('departments', fn ($departments) => collect($departments)->contains('kode_dept', 'MHO'))
            ->assertViewHas('companyOptions', fn ($options) => count($options) === 3);

        $downloadUrl = (string) $component->viewData('downloadUrl');
        parse_str((string) parse_url($downloadUrl, PHP_URL_QUERY), $query);
        $this->assertSame('xlsx', $query['download'] ?? null);
        $this->assertSame('agreements', $query['dataset'] ?? null);

        $download = $this->actingAs($admin)->get('/export?download=xlsx');
        $download->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $filename = 'Medquest_Documents_ALL_ALL_'.date('Y-m-d').'.xlsx';
        $this->assertStringContainsString($filename, (string) $download->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $download->getContent());

        $path = '/tmp/opencode/export_flow.xlsx';
        file_put_contents($path, $download->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString($agr->document_number, $sheet);
        $this->assertStringContainsString($agr->customer, $sheet);
        $zip->close();
    }

    public function test_deadline_dataset_and_scoping(): void
    {
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $other = $this->user('admin');
        $mine = $this->agreement([
            'created_by_user_id' => $legacy->id,
            'created_by_code' => 'LEG',
            'expiry_date' => date('Y-m-d', strtotime('+5 days')),
        ]);
        $hidden = $this->agreement([
            'created_by_user_id' => $other->id,
            'department' => 'GA',
            'document_number' => 'HIDDEN-1',
            'customer' => 'Hidden Customer',
            'expiry_date' => date('Y-m-d', strtotime('+5 days')),
        ]);

        $deadline = $this->exportComponent($legacy, ['dataset' => 'deadlines']);
        $deadline->assertSet('datasetMode', 'deadlines');
        $this->assertSame('deadlines', $deadline->viewData('datasetMode'));
        $dataset = $deadline->viewData('dataset');
        $this->assertSame('DEADLINE MONITORING (H-90 TO H-0)', $dataset['title']);
        $this->assertCount(1, $dataset['rows']);
        $this->assertStringContainsString($mine->customer, $dataset['rows'][0]['cells'][3]['text']);

        $filtered = $this->exportComponent($legacy, ['doc_type' => 'COOPERATION']);
        $this->assertStringContainsString($mine->document_number, $filtered->viewData('dataset')['rows'][0]['cells'][2]['text']);
    }

    public function test_drafting_review_export_uses_natural_order_and_form_meta(): void
    {
        $admin = $this->user('admin');
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '052', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051.1', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);

        $component = $this->exportComponent($admin, ['doc_type' => 'DRAFTING_REVIEW']);
        $component->assertSet('doc_type', 'DRAFTING_REVIEW');
        $dataset = $component->viewData('dataset');
        $this->assertSame('LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS', $dataset['title']);
        $this->assertSame('MJG-FOR-LAC.12-001-02', $dataset['form_meta']['doc_no']);
        $this->assertSame('00', $dataset['form_meta']['revision_no']);
        $this->assertSame('051', $dataset['rows'][0]['cells'][6]['text']);
        $this->assertSame('051.1', $dataset['rows'][1]['cells'][6]['text']);
        $this->assertSame('052', $dataset['rows'][2]['cells'][6]['text']);
    }

    public function test_dataset_filtering_actions_and_download_query_preserve_active_filters(): void
    {
        $admin = $this->user('admin');
        $this->agreement(['department' => 'MHO']);
        $this->agreement(['department' => 'GA', 'document_number' => 'GA-1', 'customer' => 'GA Customer']);

        $component = $this->exportComponent($admin, ['dept' => 'MHO', 'doc_type' => 'COOPERATION', 'q' => '  Cust  ']);
        $component->assertSet('dept', 'MHO')
            ->assertSet('doc_type', 'COOPERATION');

        $component->call('applyFilters')->assertSet('q', 'Cust');

        $downloadUrl = (string) $component->viewData('downloadUrl');
        parse_str((string) parse_url($downloadUrl, PHP_URL_QUERY), $query);
        $this->assertSame('MHO', $query['dept'] ?? null);
        $this->assertSame('COOPERATION', $query['doc_type'] ?? null);
        $this->assertSame('Cust', $query['q'] ?? null);
        $this->assertSame('xlsx', $query['download'] ?? null);

        $component->call('switchDataset', 'deadlines')
            ->assertSet('datasetMode', 'deadlines');
        $this->assertSame('DEADLINE MONITORING (H-90 TO H-0)', $component->viewData('dataset')['title']);

        $component->call('resetFilters')
            ->assertSet('datasetMode', 'agreements')
            ->assertSet('dept', 'ALL')
            ->assertSet('company', 'ALL')
            ->assertSet('doc_type', 'ALL')
            ->assertSet('proses', 'ALL')
            ->assertSet('status', 'ALL')
            ->assertSet('date_field', 'expiry_date')
            ->assertSet('date_from', '')
            ->assertSet('date_to', '')
            ->assertSet('q', '');

        parse_str((string) parse_url((string) $component->viewData('downloadUrl'), PHP_URL_QUERY), $resetQuery);
        $this->assertSame('ALL', $resetQuery['dept'] ?? null);
        $this->assertSame('xlsx', $resetQuery['download'] ?? null);

        $this->actingAs($admin)->get('/export?dataset=deadlines')
            ->assertOk()
            ->assertSeeLivewire(ExportIndex::class);
    }

    public function test_custom_active_document_type_is_available_in_filter_and_dataset(): void
    {
        $admin = $this->user('admin');
        DocumentType::create(['code' => 'NDA', 'title' => 'Non-Disclosure Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'OLD_TYPE', 'title' => 'Inactive Type', 'is_active' => false]);
        $this->agreement([
            'doc_type' => 'NDA',
            'document_number' => 'NDA-001',
            'customer' => 'Custom Type Customer',
        ]);

        $component = $this->exportComponent($admin);
        $types = collect($component->viewData('documentTypes'));
        $this->assertTrue($types->contains(fn ($type) => $type['code'] === 'NDA' && $type['title'] === 'Non-Disclosure Agreement'));
        $this->assertFalse($types->contains(fn ($type) => $type['code'] === 'OLD_TYPE'));

        $filtered = $this->exportComponent($admin, ['doc_type' => 'NDA']);
        $filters = $filtered->viewData('filters');
        $this->assertSame('NDA', $filters['selectedDocType']);
        $texts = collect($filtered->viewData('dataset')['rows'])
            ->flatMap(fn ($row) => collect($row['cells'])->pluck('text'))
            ->implode("\n");
        $this->assertStringContainsString('Custom Type Customer', $texts);
    }

    public function test_all_documents_export_keeps_drafting_review_customer_title(): void
    {
        $admin = $this->user('admin');
        $this->agreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'document_number' => 'DR-ALL-001',
            'customer' => 'Drafting All Customer',
            'document_title' => 'Drafting All Title',
            'product_description' => 'Drafting All Product',
        ]);

        $dataset = $this->exportComponent($admin)->viewData('dataset');
        $texts = collect($dataset['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))
            ->implode("\n");

        $this->assertStringContainsString('Drafting All Customer', $texts);
        $this->assertStringNotContainsString('Drafting All Title', $texts);
    }

    public function test_page_route_is_get_only(): void
    {
        $this->assertTrue(Route::has('export.index'));

        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => $route->uri() === 'export');
        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
    }
}
