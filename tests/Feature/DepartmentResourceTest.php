<?php

namespace Tests\Feature;

use App\Livewire\Departments\Create as DepartmentCreate;
use App\Livewire\Departments\Edit as DepartmentEdit;
use App\Livewire\Departments\Index as DepartmentIndex;
use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class DepartmentResourceTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = []): User
    {
        self::$seq++;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Department User '.self::$seq,
            'kode_singkatan' => 'DU'.self::$seq,
            'email' => 'dept'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function department(string $code, string $name, ?string $description = null): Department
    {
        return Department::create([
            'kode_dept' => $code,
            'nama_dept' => $name,
            'deskripsi' => $description,
            'created_at' => now(),
        ]);
    }

    private function agreement(User $creator, string $department): Agreement
    {
        self::$seq++;

        return Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 900 + self::$seq,
            'department' => $department,
            'document_number' => 'DEPT-DOC-'.self::$seq,
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => strtoupper($creator->kode_singkatan),
            'created_by_log' => strtoupper($creator->kode_singkatan).', 01 JAN 2026',
        ]);
    }

    public function test_index_shows_summary_and_supports_search_and_filter(): void
    {
        $admin = $this->user('admin');
        $this->department('MHO', 'Legal Operations', 'Main legal desk');
        $this->department('FIN', 'Finance', 'Finance team');
        $this->agreement($admin, 'MHO');

        $this->actingAs($admin)->get('/departments')
            ->assertOk()
            ->assertSeeLivewire(DepartmentIndex::class)
            ->assertSee('MHO')
            ->assertSee('FIN')
            ->assertSee('Legal Operations');

        $component = Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentIndex::class);
        $summary = $component->viewData('summary');
        $this->assertSame(2, $summary['total_departments']);
        $this->assertSame(1, $summary['with_documents']);
        $this->assertSame(1, $summary['empty_departments']);
        $this->assertSame(1, $summary['total_documents']);
        $departments = collect($component->viewData('departments'));
        $this->assertSame(['FIN', 'MHO'], $departments->pluck('kode_dept')->all());
        $this->assertSame(0, $departments->firstWhere('kode_dept', 'FIN')['documents_count']);
        $this->assertSame(1, $departments->firstWhere('kode_dept', 'MHO')['documents_count']);

        $searched = Livewire::actingAs($admin)
            ->withQueryParams(['q' => 'legal', 'filter' => 'with_docs', 'sort' => 'name_desc'])
            ->test(DepartmentIndex::class);
        $rows = collect($searched->viewData('departments'));
        $this->assertSame(['MHO'], $rows->pluck('kode_dept')->all());
        $filters = $searched->viewData('filters');
        $this->assertSame('legal', $filters['q']);
        $this->assertSame('with_docs', $filters['filter']);
        $this->assertSame('name_desc', $filters['sort']);

        $empty = Livewire::actingAs($admin)
            ->withQueryParams(['filter' => 'empty'])
            ->test(DepartmentIndex::class);
        $this->assertSame(['FIN'], collect($empty->viewData('departments'))->pluck('kode_dept')->all());

        $nameDesc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'nama_dept', 'dir' => 'desc'])
            ->test(DepartmentIndex::class);
        $this->assertSame(['MHO', 'FIN'], collect($nameDesc->viewData('departments'))->pluck('kode_dept')->all());
        $this->assertSame('nama_dept', $nameDesc->viewData('filters')['sort']);
        $this->assertSame('desc', $nameDesc->viewData('filters')['dir']);

        $documentsDesc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'agreements_count', 'dir' => 'desc'])
            ->test(DepartmentIndex::class);
        $this->assertCount(2, $documentsDesc->viewData('departments'));
        $this->assertSame(['MHO', 'FIN'], collect($documentsDesc->viewData('departments'))->pluck('kode_dept')->all());

        $invalid = Livewire::actingAs($admin)
            ->withQueryParams(['filter' => 'bogus', 'sort' => 'bogus', 'dir' => 'bogus'])
            ->test(DepartmentIndex::class);
        $this->assertSame('all', $invalid->viewData('filters')['filter']);
        $this->assertSame('code_asc', $invalid->viewData('filters')['sort']);
        $this->assertSame('asc', $invalid->viewData('filters')['dir']);

        $interactive = Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentIndex::class)
            ->call('sortBy', 'nama_dept')
            ->assertSet('sort', 'nama_dept')
            ->assertSet('dir', 'asc')
            ->call('sortBy', 'nama_dept')
            ->assertSet('dir', 'desc')
            ->set('q', 'legal')
            ->set('filter', 'with_docs')
            ->set('company_id', '1')
            ->call('resetFilters')
            ->assertSet('q', '')
            ->assertSet('filter', 'all')
            ->assertSet('company_id', '')
            ->assertSet('sort', 'code_asc')
            ->assertSet('dir', 'asc');
        $this->assertSame(['FIN', 'MHO'], collect($interactive->viewData('departments'))->pluck('kode_dept')->all());
    }

    public function test_index_sorts_departments_by_company_name(): void
    {
        $admin = $this->user('admin');
        $zeta = Company::create(['kode_company' => 'ZET', 'nama_company' => 'Zeta Corp', 'created_at' => now()]);
        $alpha = Company::create(['kode_company' => 'ALP', 'nama_company' => 'Alpha Corp', 'created_at' => now()]);
        $zDept = $this->department('Z01', 'Zeta Department');
        $zDept->update(['company_id' => $zeta->id]);
        $aDept = $this->department('A01', 'Alpha Department');
        $aDept->update(['company_id' => $alpha->id]);

        $asc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'company', 'dir' => 'asc'])
            ->test(DepartmentIndex::class);
        $this->assertSame(['A01', 'Z01'], collect($asc->viewData('departments'))->pluck('kode_dept')->all());

        $desc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'company', 'dir' => 'desc'])
            ->test(DepartmentIndex::class);
        $this->assertSame(['Z01', 'A01'], collect($desc->viewData('departments'))->pluck('kode_dept')->all());
    }

    public function test_guest_and_unauthorized_user_cannot_manage_departments(): void
    {
        $department = $this->department('MHO', 'Legal Operations');
        $urls = [
            '/departments',
            '/departments/create',
            '/departments/'.$department->uuid.'/edit',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $legacy = $this->user('user');
        foreach ($urls as $url) {
            $this->actingAs($legacy)->get($url)
                ->assertRedirect(route('documents.index'));
            $this->assertSame('error', session('toasts.0.category'));
            $this->assertStringContainsString('permission to manage departments', (string) session('toasts.0.description'));
        }
    }

    public function test_mutation_actions_enforce_department_permissions(): void
    {
        $admin = $this->user('admin');
        $legacy = $this->user('user');
        $department = $this->department('MHO', 'Legal Operations');

        $this->actingAs($admin);
        $create = Livewire::test(DepartmentCreate::class);
        $edit = Livewire::test(DepartmentEdit::class, ['department' => $department]);
        $index = Livewire::test(DepartmentIndex::class);

        $this->actingAs($legacy);
        $create->set('kode_dept', 'DENIED')
            ->set('nama_dept', 'Denied Department')
            ->call('save')
            ->assertForbidden();
        $edit->set('nama_dept', 'Denied Rename')
            ->call('save')
            ->assertForbidden();
        $index->call('delete', $department->uuid)
            ->assertRedirect(route('documents.index'));

        $this->assertSame('error', session('toasts.0.category'));
        $this->assertDatabaseHas('departments', [
            'kode_dept' => 'MHO',
            'nama_dept' => 'Legal Operations',
        ]);
        $this->assertDatabaseMissing('departments', ['kode_dept' => 'DENIED']);
    }

    public function test_obsolete_department_mutation_routes_are_removed(): void
    {
        $admin = $this->user('admin');
        $department = $this->department('MHO', 'Legal Operations');

        foreach ([
            'departments.store',
            'departments.store.resource',
            'departments.update',
            'departments.destroy',
        ] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        $this->actingAs($admin)->post('/departments/create', [
            'kode_dept' => 'NEW',
            'nama_dept' => 'New Department',
        ])->assertStatus(405);
        $this->actingAs($admin)->put('/departments/'.$department->uuid, [
            'nama_dept' => 'Renamed',
        ])->assertStatus(404);
        $this->actingAs($admin)->patch('/departments/'.$department->uuid, [
            'nama_dept' => 'Renamed',
        ])->assertStatus(404);
        $this->actingAs($admin)->delete('/departments/'.$department->uuid)->assertStatus(404);

        $this->assertDatabaseHas('departments', [
            'kode_dept' => 'MHO',
            'nama_dept' => 'Legal Operations',
        ]);
    }

    public function test_department_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/departments/create')
            ->assertOk()
            ->assertSeeLivewire(DepartmentCreate::class)
            ->assertSee('Add Department');

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentCreate::class)
            ->set('kode_dept', ' mkt-1 ')
            ->set('nama_dept', '  Marketing  ')
            ->set('deskripsi', '  Marketing team  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('departments.index'));

        $department = Department::where('kode_dept', 'MKT-1')->firstOrFail();
        $this->assertSame('Marketing', $department->nama_dept);
        $this->assertSame('Marketing team', $department->deskripsi);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('MKT-1', (string) session('toasts.0.description'));

        $this->actingAs($admin)->get('/departments/'.$department->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(DepartmentEdit::class)
            ->assertSee('MKT-1')
            ->assertSee('Marketing');

        Livewire::actingAs($admin)
            ->test(DepartmentEdit::class, ['department' => $department])
            ->set('nama_dept', '  Marketing & Communications  ')
            ->set('deskripsi', 'Updated description')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('departments.index'));

        $department->refresh();
        $this->assertSame('MKT-1', $department->kode_dept);
        $this->assertSame('Marketing & Communications', $department->nama_dept);
        $this->assertSame('Updated description', $department->deskripsi);
        $this->assertSame('success', session('toasts.0.category'));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentIndex::class)
            ->call('delete', $department->uuid)
            ->assertRedirect(route('departments.index'));
        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('MKT-1', (string) session('toasts.0.description'));
    }

    public function test_department_create_validates_required_fields_unique_code_and_company_exists(): void
    {
        $admin = $this->user('admin');
        $this->department('MKT-1', 'Marketing');
        $this->department('MKT-2', 'Sales');

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentCreate::class)
            ->set('kode_dept', '')
            ->set('nama_dept', '')
            ->call('save')
            ->assertHasErrors(['kode_dept', 'nama_dept']);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentCreate::class)
            ->set('kode_dept', ' mkt-1 ')
            ->set('nama_dept', 'Duplicate')
            ->call('save')
            ->assertHasErrors('kode_dept');

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentCreate::class)
            ->set('company_id', '999999')
            ->set('kode_dept', 'VALID')
            ->set('nama_dept', 'Valid Department')
            ->call('save')
            ->assertHasErrors('company_id');

        $this->assertSame(2, Department::count());
    }

    public function test_department_with_documents_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $department = $this->department('MHO', 'Legal Operations');
        $this->agreement($admin, 'MHO');

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentIndex::class)
            ->call('delete', $department->uuid)
            ->assertRedirect(route('departments.index'));

        $this->assertSame('error', session('toasts.0.category'));
        $this->assertStringContainsString('Cannot delete department MHO', (string) session('toasts.0.description'));
        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }
}
