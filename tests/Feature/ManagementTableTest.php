<?php

namespace Tests\Feature;

use App\Livewire\Companies\Index as CompanyIndex;
use App\Livewire\Departments\Index as DepartmentIndex;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManagementTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_company_and_department_tables_paginate_and_reset_on_search(): void
    {
        $admin = User::create([
            'nama_lengkap' => 'Table Admin', 'email' => 'table@example.test', 'password' => bcrypt('x'),
            'kode_singkatan' => 'TBL', 'role' => 'superadmin', 'status' => 'approved',
        ]);
        $admin->assignRole('superadmin');
        foreach (range(1, 16) as $i) {
            Company::create(['kode_company' => 'ZC'.$i, 'nama_company' => 'Zeta Company '.$i]);
            Department::create(['kode_dept' => 'ZD'.$i, 'nama_dept' => 'Zeta Department '.$i]);
        }

        foreach ([CompanyIndex::class => 'companies', DepartmentIndex::class => 'departments'] as $class => $key) {
            $component = Livewire::actingAs($admin)->test($class);
            $total = $component->viewData('paginator')->total();
            $this->assertGreaterThan(10, $total);

            $component->assertSee("Menampilkan 1–10 dari {$total} data")
                ->assertSee('Baris per halaman')
                ->assertSee('Terapkan filter')
                ->call('nextPage', 'page');
            $this->assertSame(2, $component->viewData('paginator')->currentPage());
            $this->assertCount($total - 10, $component->viewData($key));

            $component->set('q', 'Zeta')->call('applyFilters')->assertSee('Menampilkan 1–10 dari 16 data')
                ->set('perPage', 25)->assertSee('Menampilkan 1–16 dari 16 data')
                ->set('perPage', 0)->assertSee('Menampilkan 1–16 dari 16 data');
        }
    }
}
