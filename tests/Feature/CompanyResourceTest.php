<?php

namespace Tests\Feature;

use App\Livewire\Companies\Create as CompanyCreate;
use App\Livewire\Companies\Edit as CompanyEdit;
use App\Livewire\Companies\Index as CompanyIndex;
use App\Livewire\Companies\Show as CompanyShow;
use App\Livewire\Departments\Create as DepartmentCreate;
use App\Livewire\Departments\Edit as DepartmentEdit;
use App\Livewire\Departments\Index as DepartmentIndex;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyResourceTest extends TestCase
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
            'nama_lengkap' => 'Company User '.self::$seq,
            'kode_singkatan' => 'CU'.self::$seq,
            'email' => 'company'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function company(string $code, string $name, ?string $description = null): Company
    {
        return Company::create([
            'kode_company' => $code,
            'nama_company' => $name,
            'deskripsi' => $description,
            'created_at' => now(),
        ]);
    }

    private function department(string $code, string $name, ?int $companyId = null): Department
    {
        return Department::create([
            'company_id' => $companyId,
            'kode_dept' => $code,
            'nama_dept' => $name,
            'deskripsi' => null,
            'created_at' => now(),
        ]);
    }

    public function test_guest_and_unauthorized_user_cannot_manage_companies(): void
    {
        $company = $this->company('MJG', 'Medquest Jaya Global');
        $urls = [
            '/companies',
            '/companies/create',
            '/companies/'.$company->uuid,
            '/companies/'.$company->uuid.'/edit',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $user = $this->user('user');
        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)
                ->assertRedirect(route('documents.index'));
            $this->assertSame('error', session('toasts.0.category'));
            $this->assertStringContainsString('izin untuk mengelola perusahaan', (string) session('toasts.0.description'));
        }
    }

    public function test_mutation_actions_enforce_company_permissions(): void
    {
        $admin = $this->user('admin');
        $legacy = $this->user('user');
        $company = $this->company('MJG', 'Medquest Jaya Global');

        $this->actingAs($admin);
        $create = Livewire::test(CompanyCreate::class);
        $edit = Livewire::test(CompanyEdit::class, ['company' => $company]);
        $index = Livewire::test(CompanyIndex::class);

        $this->actingAs($legacy);
        $create->set('kode_company', 'DENIED')
            ->set('nama_company', 'Denied Co')
            ->call('save')
            ->assertForbidden();
        $edit->set('nama_company', 'Denied Rename')
            ->call('save')
            ->assertForbidden();
        $index->call('delete', $company->uuid)
            ->assertRedirect(route('documents.index'));

        $this->assertSame('error', session('toasts.0.category'));
        $this->assertDatabaseHas('companies', [
            'kode_company' => 'MJG',
            'nama_company' => 'Medquest Jaya Global',
        ]);
        $this->assertDatabaseMissing('companies', ['kode_company' => 'DENIED']);
    }

    public function test_obsolete_company_mutation_routes_are_removed(): void
    {
        $admin = $this->user('admin');
        $company = $this->company('MJG', 'Medquest Jaya Global');

        foreach (['companies.store.resource', 'companies.update', 'companies.destroy'] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        $this->actingAs($admin)->post('/companies/create', [
            'kode_company' => 'NEW',
            'nama_company' => 'New Co',
        ])->assertStatus(405);
        $this->actingAs($admin)->put('/companies/'.$company->uuid, [
            'nama_company' => 'Renamed',
        ])->assertStatus(405);
        $this->actingAs($admin)->patch('/companies/'.$company->uuid, [
            'nama_company' => 'Renamed',
        ])->assertStatus(405);
        $this->actingAs($admin)->delete('/companies/'.$company->uuid)->assertStatus(405);

        $this->assertDatabaseHas('companies', [
            'kode_company' => 'MJG',
            'nama_company' => 'Medquest Jaya Global',
        ]);
    }

    public function test_index_shows_summary_search_filter_sort_and_company_counts(): void
    {
        $admin = $this->user('admin');
        $first = $this->company('MJG', 'Medquest Jaya Global', 'Parent company');
        $second = $this->company('MMG', 'Medquest Mitra Global');
        $this->department('MHO', 'Medical Healthcare', $first->id);
        $this->department('MBB', 'Medical Blood Bank', $first->id);

        $this->actingAs($admin)->get('/companies')
            ->assertOk()
            ->assertSeeLivewire(CompanyIndex::class)
            ->assertSee('MJG')
            ->assertSee('MMG')
            ->assertSee('Parent company');

        $component = Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(CompanyIndex::class);
        $companies = collect($component->viewData('companies'));
        $this->assertSame(['MJG', 'MMG'], $companies->pluck('kode_company')->all());
        $this->assertSame(2, $companies->firstWhere('kode_company', 'MJG')['departments_count']);
        $this->assertSame(0, $companies->firstWhere('kode_company', 'MMG')['departments_count']);
        $summary = $component->viewData('summary');
        $this->assertSame(2, $summary['total_companies']);
        $this->assertSame(1, $summary['with_departments']);
        $this->assertSame(1, $summary['empty_companies']);
        $this->assertSame(2, $summary['total_departments']);
        $this->assertSame('all', $component->viewData('filters')['filter']);

        $search = Livewire::actingAs($admin)
            ->withQueryParams(['q' => 'Mitra'])
            ->test(CompanyIndex::class);
        $search->assertSet('q', 'Mitra');
        $this->assertSame(['MMG'], collect($search->viewData('companies'))->pluck('kode_company')->all());

        $withDepartments = Livewire::actingAs($admin)
            ->withQueryParams(['filter' => 'with_departments'])
            ->test(CompanyIndex::class);
        $this->assertSame(['MJG'], collect($withDepartments->viewData('companies'))->pluck('kode_company')->all());

        $empty = Livewire::actingAs($admin)
            ->withQueryParams(['filter' => 'empty'])
            ->test(CompanyIndex::class);
        $this->assertSame(['MMG'], collect($empty->viewData('companies'))->pluck('kode_company')->all());

        $nameDesc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'name_desc'])
            ->test(CompanyIndex::class);
        $this->assertSame(['MMG', 'MJG'], collect($nameDesc->viewData('companies'))->pluck('kode_company')->all());

        $departmentsDesc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'departments_count', 'dir' => 'desc'])
            ->test(CompanyIndex::class);
        $this->assertSame(['MJG', 'MMG'], collect($departmentsDesc->viewData('companies'))->pluck('kode_company')->all());
        $this->assertSame('departments_count', $departmentsDesc->viewData('filters')['sort']);
        $this->assertSame('desc', $departmentsDesc->viewData('filters')['dir']);

        $codeDesc = Livewire::actingAs($admin)
            ->withQueryParams(['sort' => 'kode_company', 'dir' => 'desc'])
            ->test(CompanyIndex::class);
        $this->assertSame(['MMG', 'MJG'], collect($codeDesc->viewData('companies'))->pluck('kode_company')->all());

        $invalid = Livewire::actingAs($admin)
            ->withQueryParams(['filter' => 'bogus', 'sort' => 'bogus', 'dir' => 'bogus'])
            ->test(CompanyIndex::class);
        $this->assertSame('all', $invalid->viewData('filters')['filter']);
        $this->assertSame('code_asc', $invalid->viewData('filters')['sort']);
        $this->assertSame('asc', $invalid->viewData('filters')['dir']);

        $interactive = Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(CompanyIndex::class)
            ->call('sortBy', 'nama_company')
            ->assertSet('sort', 'nama_company')
            ->assertSet('dir', 'asc')
            ->call('sortBy', 'nama_company')
            ->assertSet('dir', 'desc')
            ->call('resetFilters')
            ->assertSet('q', '')
            ->assertSet('filter', 'all')
            ->assertSet('sort', 'code_asc')
            ->assertSet('dir', 'asc');
        $this->assertSame(['MJG', 'MMG'], collect($interactive->viewData('companies'))->pluck('kode_company')->all());
    }

    public function test_company_show_lists_only_its_departments(): void
    {
        $admin = $this->user('admin');
        $parent = $this->company('MJG', 'Medquest Jaya Global');
        $other = $this->company('MMG', 'Medquest Mitra Global');
        $this->department('MHO', 'Medical Healthcare', $parent->id);
        $this->department('MMG', 'MMG Division', $other->id);

        $this->actingAs($admin)->get('/companies/'.$parent->uuid)
            ->assertOk()
            ->assertSeeLivewire(CompanyShow::class)
            ->assertSee('Medquest Jaya Global')
            ->assertSee('MHO')
            ->assertSee('Medical Healthcare')
            ->assertDontSee('MMG Division');

        $component = Livewire::actingAs($admin)->test(CompanyShow::class, ['company' => $parent]);
        $departments = collect($component->viewData('departments'));
        $this->assertSame(['MHO'], $departments->pluck('kode_dept')->all());
        $this->assertSame(1, $component->get('company')->departments_count);

        $this->assertSame($parent->id, Department::where('kode_dept', 'MHO')->firstOrFail()->company->id);
        $this->assertTrue($parent->departments()->where('kode_dept', 'MHO')->exists());
    }

    public function test_company_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/companies/create')
            ->assertOk()
            ->assertSeeLivewire(CompanyCreate::class)
            ->assertSee('Tambah perusahaan');

        Livewire::actingAs($admin)
            ->test(CompanyCreate::class)
            ->set('kode_company', '  mgs-1  ')
            ->set('nama_company', '  Medquest Global Services  ')
            ->set('deskripsi', '  Support company  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/companies')
            ->assertNotDispatched('toasts');

        $company = Company::where('kode_company', 'MGS-1')->firstOrFail();
        $this->assertSame('Medquest Global Services', $company->nama_company);
        $this->assertSame('Support company', $company->deskripsi);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('MGS-1', (string) session('toasts.0.description'));

        $this->actingAs($admin)->get('/companies/'.$company->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(CompanyEdit::class)
            ->assertSee('MGS-1')
            ->assertSee('Medquest Global Services');

        Livewire::actingAs($admin)
            ->test(CompanyEdit::class, ['company' => $company])
            ->set('nama_company', '  Renamed Services  ')
            ->set('deskripsi', 'Updated')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/companies');

        $company->refresh();
        $this->assertSame('MGS-1', $company->kode_company);
        $this->assertSame('Renamed Services', $company->nama_company);
        $this->assertSame('Updated', $company->deskripsi);
        $this->assertSame('success', session('toasts.0.category'));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(CompanyIndex::class)
            ->call('delete', $company->uuid)
            ->assertRedirect('/companies');
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('MGS-1', (string) session('toasts.0.description'));
    }

    public function test_company_create_and_update_validate_required_fields_and_unique_code(): void
    {
        $admin = $this->user('admin');
        $existing = $this->company('MJG', 'Medquest Jaya Global');

        Livewire::actingAs($admin)
            ->test(CompanyCreate::class)
            ->set('kode_company', '')
            ->set('nama_company', '')
            ->call('save')
            ->assertHasErrors(['kode_company', 'nama_company']);

        Livewire::actingAs($admin)
            ->test(CompanyCreate::class)
            ->set('kode_company', ' mjg ')
            ->set('nama_company', 'Duplicate Company')
            ->call('save')
            ->assertHasErrors('kode_company');

        Livewire::actingAs($admin)
            ->test(CompanyEdit::class, ['company' => $existing])
            ->set('nama_company', '')
            ->call('save')
            ->assertHasErrors('nama_company');

        $this->assertSame(1, Company::count());
        $this->assertSame('Medquest Jaya Global', $existing->fresh()->nama_company);
    }

    public function test_company_delete_is_blocked_while_departments_are_assigned(): void
    {
        $admin = $this->user('admin');
        $company = $this->company('MJG', 'Medquest Jaya Global');
        $this->department('MHO', 'Medical Healthcare', $company->id);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(CompanyIndex::class)
            ->call('delete', $company->uuid)
            ->assertRedirect('/companies');
        $this->assertSame('error', session('toasts.0.category'));
        $this->assertStringContainsString('Perusahaan MJG tidak dapat dihapus', (string) session('toasts.0.description'));
        $this->assertDatabaseHas('companies', ['id' => $company->id]);
    }

    public function test_department_resources_accept_company_assignment_and_filter(): void
    {
        $admin = $this->user('admin');
        $company = $this->company('MJG', 'Medquest Jaya Global');
        $other = $this->company('MMG', 'Medquest Mitra Global');

        $this->actingAs($admin)->get('/departments/create?company_id='.$company->id)
            ->assertOk()
            ->assertSeeLivewire(DepartmentCreate::class)
            ->assertSee('MJG')
            ->assertSee('MMG');

        $create = Livewire::actingAs($admin)
            ->withQueryParams(['company_id' => (string) $company->id])
            ->test(DepartmentCreate::class);
        $create->assertSet('company_id', (string) $company->id);
        $this->assertCount(2, $create->viewData('companies'));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DepartmentCreate::class)
            ->set('company_id', (string) $company->id)
            ->set('kode_dept', 'NEW')
            ->set('nama_dept', 'New Department')
            ->set('deskripsi', 'Assigned department')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/departments');

        $department = Department::where('kode_dept', 'NEW')->firstOrFail();
        $this->assertSame($company->id, $department->company_id);
        $this->assertSame('MJG', $department->company->kode_company);
        $this->assertSame('success', session('toasts.0.category'));

        $this->actingAs($admin)->get('/departments?company_id='.$company->id)
            ->assertOk()
            ->assertSeeLivewire(DepartmentIndex::class)
            ->assertSee('NEW')
            ->assertSee('MJG');

        $filtered = Livewire::actingAs($admin)
            ->withQueryParams(['company_id' => (string) $company->id])
            ->test(DepartmentIndex::class);
        $filtered->assertSet('company_id', (string) $company->id);
        $this->assertSame(['NEW'], collect($filtered->viewData('departments'))->pluck('kode_dept')->all());
        $this->assertSame((string) $company->id, $filtered->viewData('filters')['company_id']);
        $this->assertCount(2, $filtered->viewData('companies'));

        $search = Livewire::actingAs($admin)
            ->withQueryParams(['q' => 'Mitra'])
            ->test(DepartmentIndex::class);
        $this->assertCount(0, $search->viewData('departments'));

        $this->actingAs($admin)->get('/departments/'.$department->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(DepartmentEdit::class)
            ->assertSee('NEW')
            ->assertSee('New Department');

        Livewire::actingAs($admin)
            ->test(DepartmentEdit::class, ['department' => $department])
            ->set('company_id', (string) $other->id)
            ->set('nama_dept', 'Moved Department')
            ->set('deskripsi', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/departments');
        $this->assertSame($other->id, $department->fresh()->company_id);
        $this->assertSame('Moved Department', $department->fresh()->nama_dept);
        $this->assertNull($department->fresh()->deskripsi);
    }

    public function test_reference_seeder_creates_three_companies_and_assigns_departments(): void
    {
        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame(3, Company::count());
        $this->assertSame(10, Department::count());
        $mjg = Company::where('kode_company', 'MJG')->firstOrFail();
        $this->assertSame(10, Department::where('company_id', $mjg->id)->count());
    }
}
