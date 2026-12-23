<?php

namespace Tests\Feature;

use App\Livewire\Documents\Create;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentFormCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_is_hidden_and_cleared_for_a_company_without_departments(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::create(['nama_lengkap' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'kode_singkatan' => 'ADM', 'role' => 'superadmin', 'status' => 'approved']);
        $user->assignRole('superadmin');
        $with = Company::create(['kode_company' => 'AAA', 'nama_company' => 'With Departments']);
        Company::create(['kode_company' => 'BBB', 'nama_company' => 'Without Departments']);
        Department::create(['company_id' => $with->id, 'kode_dept' => 'ZZZ', 'nama_dept' => 'Zed']);

        Livewire::actingAs($user)->test(Create::class)
            ->assertDontSee('id="department"', false)
            ->set('company_name', 'With Departments')
            ->assertSee('id="department"', false)
            ->set('company_name', 'Without Departments')
            ->assertDontSee('id="department"', false)
            ->assertSet('department', '')
            ->set('company_name', 'OTHER')
            ->assertDontSee('id="department"', false)
            ->set('company_name', 'With Departments')
            ->assertSeeHtmlInOrder(['id="doc_type"', 'id="company_name"', 'id="department"']);
    }
}
