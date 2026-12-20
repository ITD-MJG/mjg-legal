<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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
            'allowed_departments' => 'ALL',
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

    public function test_guest_and_regular_user_cannot_access_companies(): void
    {
        $this->get('/companies')->assertRedirect('/login');
        $this->get('/companies/create')->assertRedirect('/login');

        $user = $this->user('user');
        $this->actingAs($user)->get('/companies')
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('toasts.0.category', 'error');
        $this->actingAs($user)->post('/companies/create', [
            'kode_company' => 'DENIED',
            'nama_company' => 'Denied Co',
        ])->assertForbidden();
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->has('companies', 2)
                ->where('companies.0.kode_company', 'MJG')
                ->where('companies.0.departments_count', 2)
                ->where('companies.1.departments_count', 0)
                ->where('summary.total_companies', 2)
                ->where('summary.with_departments', 1)
                ->where('summary.empty_companies', 1)
                ->where('summary.total_departments', 2)
                ->where('filters.filter', 'all')
            );

        $this->actingAs($admin)->get('/companies?q=Mitra')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->has('companies', 1)
                ->where('companies.0.kode_company', 'MMG')
            );

        $this->actingAs($admin)->get('/companies?filter=with_departments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->has('companies', 1)
                ->where('companies.0.kode_company', 'MJG')
            );

        $this->actingAs($admin)->get('/companies?sort=name_desc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->where('companies.0.kode_company', 'MMG')
            );

        $this->actingAs($admin)->get('/companies?sort=departments_count&dir=desc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->where('companies.0.kode_company', 'MJG')
                ->where('filters.sort', 'departments_count')
                ->where('filters.dir', 'desc')
            );

        $this->actingAs($admin)->get('/companies?sort=kode_company&dir=desc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Index')
                ->where('companies.0.kode_company', 'MMG')
                ->where('companies.1.kode_company', 'MJG')
            );
    }

    public function test_company_show_lists_only_its_departments(): void
    {
        $admin = $this->user('admin');
        $parent = $this->company('MJG', 'Medquest Jaya Global');
        $other = $this->company('MMG', 'Medquest Mitra Global');
        $this->department('MHO', 'Medical Healthcare', $parent->id);
        $this->department('MMG', 'MMG Division', $other->id);

        $this->actingAs($admin)->get('/companies/'.$parent->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Show')
                ->where('company.kode_company', 'MJG')
                ->where('company.departments_count', 1)
                ->has('departments', 1)
                ->where('departments.0.kode_dept', 'MHO')
            );

        $this->assertSame($parent->id, Department::where('kode_dept', 'MHO')->firstOrFail()->company->id);
        $this->assertTrue($parent->departments()->where('kode_dept', 'MHO')->exists());
    }

    public function test_company_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/companies/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Companies/Create'));

        $this->actingAs($admin)->post('/companies/create', [
            'kode_company' => 'mgs-1',
            'nama_company' => 'Medquest Global Services',
            'deskripsi' => 'Support company',
        ])->assertRedirect('/companies');

        $company = Company::where('kode_company', 'MGS-1')->firstOrFail();
        $this->assertSame('Medquest Global Services', $company->nama_company);

        $this->actingAs($admin)->get('/companies/'.$company->id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Edit')
                ->where('company.id', $company->id)
            );

        $this->actingAs($admin)->put('/companies/'.$company->id, [
            'kode_company' => 'CHANGED',
            'nama_company' => 'Renamed Services',
            'deskripsi' => 'Updated',
        ])->assertRedirect('/companies');

        $company->refresh();
        $this->assertSame('MGS-1', $company->kode_company);
        $this->assertSame('Renamed Services', $company->nama_company);
        $this->assertSame('Updated', $company->deskripsi);

        $this->actingAs($admin)->delete('/companies/'.$company->id)->assertRedirect('/companies');
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_company_delete_is_blocked_while_departments_are_assigned(): void
    {
        $admin = $this->user('admin');
        $company = $this->company('MJG', 'Medquest Jaya Global');
        $this->department('MHO', 'Medical Healthcare', $company->id);

        $this->actingAs($admin)->delete('/companies/'.$company->id)
            ->assertRedirect('/companies')
            ->assertSessionHas('toasts.0.category', 'error');
        $this->assertDatabaseHas('companies', ['id' => $company->id]);
    }

    public function test_department_resources_accept_company_assignment_and_filter(): void
    {
        $admin = $this->user('admin');
        $company = $this->company('MJG', 'Medquest Jaya Global');
        $other = $this->company('MMG', 'Medquest Mitra Global');

        $this->actingAs($admin)->get('/departments/create?company_id='.$company->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Departments/Create')
                ->where('selected_company_id', $company->id)
                ->has('companies', 2)
            );

        $this->actingAs($admin)->post('/departments/create', [
            'company_id' => $company->id,
            'kode_dept' => 'NEW',
            'nama_dept' => 'New Department',
            'deskripsi' => 'Assigned department',
        ])->assertRedirect('/departments');

        $department = Department::where('kode_dept', 'NEW')->firstOrFail();
        $this->assertSame($company->id, $department->company_id);
        $this->assertSame('MJG', $department->company->kode_company);

        $this->actingAs($admin)->get('/departments?company_id='.$company->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Departments/Index')
                ->has('departments', 1)
                ->where('departments.0.kode_dept', 'NEW')
                ->where('departments.0.company.kode_company', 'MJG')
                ->where('filters.company_id', (string) $company->id)
                ->has('companies', 2)
            );

        $this->actingAs($admin)->get('/departments?q=Mitra')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Departments/Index')
                ->has('departments', 0)
            );

        $this->actingAs($admin)->put('/departments/'.$department->id, [
            'company_id' => $other->id,
            'nama_dept' => 'Moved Department',
            'deskripsi' => '',
        ])->assertRedirect('/departments');
        $this->assertSame($other->id, $department->fresh()->company_id);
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
