<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->where('summary.total_departments', 2)
                ->where('summary.with_documents', 1)
                ->where('summary.empty_departments', 1)
                ->where('summary.total_documents', 1)
                ->has('departments', 2)
                ->where('departments.0.kode_dept', 'FIN')
                ->where('departments.0.documents_count', 0)
                ->where('departments.1.kode_dept', 'MHO')
                ->where('departments.1.documents_count', 1));

        $this->actingAs($admin)->get('/departments?q=legal&filter=with_docs&sort=name_desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->has('departments', 1)
                ->where('departments.0.kode_dept', 'MHO')
                ->where('filters.q', 'legal')
                ->where('filters.filter', 'with_docs')
                ->where('filters.sort', 'name_desc'));

        $this->actingAs($admin)->get('/departments?filter=empty')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->has('departments', 1)
                ->where('departments.0.kode_dept', 'FIN'));

        $this->actingAs($admin)->get('/departments?sort=nama_dept&dir=desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->where('departments.0.kode_dept', 'MHO')
                ->where('filters.sort', 'nama_dept')
                ->where('filters.dir', 'desc'));

        $this->actingAs($admin)->get('/departments?sort=agreements_count&dir=desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->has('departments', 2)
                ->where('departments.0.kode_dept', 'MHO'));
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

        $this->actingAs($admin)->get('/departments?sort=company&dir=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->where('departments.0.kode_dept', 'A01')
                ->where('departments.1.kode_dept', 'Z01'));

        $this->actingAs($admin)->get('/departments?sort=company&dir=desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Index')
                ->where('departments.0.kode_dept', 'Z01')
                ->where('departments.1.kode_dept', 'A01'));
    }

    public function test_guest_and_unauthorized_user_cannot_manage_departments(): void
    {
        $this->get('/departments')->assertRedirect(route('login'));

        $legacy = $this->user('user');
        $this->actingAs($legacy)->get('/departments')
            ->assertRedirect(route('agreements.index'))
            ->assertSessionHas('medquest_flash.type', 'error');
    }

    public function test_department_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/departments/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Departments/Create'));

        $this->actingAs($admin)->post('/departments/create', [
            'kode_dept' => ' mkt-1 ',
            'nama_dept' => 'Marketing',
            'deskripsi' => 'Marketing team',
        ])->assertRedirect(route('departments.index'));

        $department = Department::where('kode_dept', 'MKT-1')->firstOrFail();
        $this->assertSame('Marketing', $department->nama_dept);
        $this->assertSame('Marketing team', $department->deskripsi);

        $this->actingAs($admin)->post('/departments/create', [
            'kode_dept' => 'MKT-1',
            'nama_dept' => 'Duplicate',
        ])->assertSessionHasErrors('kode_dept');

        $this->actingAs($admin)->get("/departments/{$department->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Departments/Edit')
                ->where('department.kode_dept', 'MKT-1'));

        $this->actingAs($admin)->put("/departments/{$department->id}", [
            'kode_dept' => 'CHANGED',
            'nama_dept' => 'Marketing & Communications',
            'deskripsi' => 'Updated description',
        ])->assertRedirect(route('departments.index'));

        $department->refresh();
        $this->assertSame('MKT-1', $department->kode_dept);
        $this->assertSame('Marketing & Communications', $department->nama_dept);
        $this->assertSame('Updated description', $department->deskripsi);

        $this->actingAs($admin)->delete("/departments/{$department->id}")
            ->assertRedirect(route('departments.index'));
        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_department_with_documents_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $department = $this->department('MHO', 'Legal Operations');
        $this->agreement($admin, 'MHO');

        $this->actingAs($admin)->delete("/departments/{$department->id}")
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('medquest_flash.type', 'error');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }
}
