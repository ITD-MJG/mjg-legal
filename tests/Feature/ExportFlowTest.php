<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_export_page_props_and_xlsx_download(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin');
        $agr = $this->agreement();

        $this->actingAs($admin)->get('/export')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Export/Index')
                ->where('datasetMode', 'agreements')
                ->where('dataset.title', 'MEDQUEST LEGAL DOCUMENTS LIST')
                ->where('dataset.columns.0.label', 'No.')
                ->where('filters.selectedDept', 'ALL')
                ->where('filters.selectedDocType', 'ALL')
                ->has('departments')
                ->has('companyOptions', 3));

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

        $this->actingAs($legacy)->get('/export?dataset=deadlines')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Export/Index')
                ->where('datasetMode', 'deadlines')
                ->where('dataset.title', 'DEADLINE MONITORING (H-90 TO H-0)')
                ->has('dataset.rows', 1)
                ->where('dataset.rows.0.cells.3.text', fn ($text) => str_contains($text, $mine->customer)));

        $this->actingAs($legacy)->get('/export?doc_type=COOPERATION')
            ->assertInertia(fn ($page) => $page->where('dataset.rows.0.cells.2.text', $mine->document_number));
    }

    public function test_drafting_review_export_uses_natural_order_and_form_meta(): void
    {
        $admin = $this->user('admin');
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '052', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051.1', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);
        $this->agreement(['doc_type' => 'DRAFTING_REVIEW', 'document_number' => '051', 'expiry_date_na' => true, 'expiry_date' => null, 'status_proses' => 'BERJALAN']);

        $this->actingAs($admin)->get('/export?doc_type=DRAFTING_REVIEW')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Export/Index')
                ->where('dataset.title', 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS')
                ->where('dataset.form_meta.doc_no', 'MJG-FOR-LAC.12-001-02')
                ->where('dataset.form_meta.revision_no', '00')
                ->where('dataset.rows.0.cells.6.text', '051')
                ->where('dataset.rows.1.cells.6.text', '051.1')
                ->where('dataset.rows.2.cells.6.text', '052'));
    }
}
