<?php

namespace Tests\Unit;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private static int $sequence = 0;

    private function user(string $role, string $dept = 'ALL', ?string $allowed = null): User
    {
        $user = User::create([
            'nama_lengkap' => 'Test User',
            'kode_singkatan' => 'T'.(++self::$sequence),
            'password' => 'secret123',
            'departemen_default' => $dept,
            'allowed_departments' => $allowed,
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_allowed_departments_parses_explicit_list_none_and_default_fallback(): void
    {
        $this->assertSame(['GA', 'MHO'], $this->user('user', 'ALL', 'ga, mho')->allowedDepartments());
        $this->assertSame([], $this->user('user', 'GA', 'NONE')->allowedDepartments());
        $this->assertSame(['LAC'], $this->user('user', 'LAC', null)->allowedDepartments());
        $this->assertSame(['ALL'], $this->user('user', 'ALL', null)->allowedDepartments());
        $this->assertSame([], $this->user('user', 'NONE', null)->allowedDepartments());
        $this->assertSame([], $this->user('user', '', '')->allowedDepartments());
        $this->assertSame(['ALL'], $this->user('admin', 'GA', 'NONE')->allowedDepartments());
        $this->assertSame(['ALL'], $this->user('superadmin', 'GA', 'NONE')->allowedDepartments());
    }

    public function test_allowed_doc_types_depends_on_privileged_role(): void
    {
        $all = ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'];
        $base = ['COOPERATION', 'COMPANY', 'PRINCIPAL'];

        $this->assertSame($all, $this->user('admin')->allowedDocTypes());
        $this->assertSame($all, $this->user('superadmin')->allowedDocTypes());
        $this->assertSame($base, $this->user('user')->allowedDocTypes());
    }

    public function test_role_helpers_use_spatie_roles(): void
    {
        $admin = $this->user('admin');
        $superadmin = $this->user('superadmin');
        $user = $this->user('user');

        $this->assertTrue($admin->isPrivileged());
        $this->assertTrue($superadmin->isPrivileged());
        $this->assertFalse($user->isPrivileged());
        $this->assertTrue($superadmin->isStrictSuperadmin());
        $this->assertFalse($admin->isStrictSuperadmin());
    }
}
