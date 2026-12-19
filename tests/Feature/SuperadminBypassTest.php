<?php

namespace Tests\Feature;

use App\Models\NotificationRecipient;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SuperadminBypassTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role): User
    {
        self::$seq++;
        $user = User::create([
            'nama_lengkap' => 'Bypass User '.self::$seq,
            'kode_singkatan' => 'BP'.self::$seq,
            'email' => 'bypass'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_superadmin_bypasses_gates_and_permissions_even_when_role_permissions_are_revoked(): void
    {
        $superadmin = $this->user('superadmin');
        $admin = $this->user('admin');

        Role::findByName('superadmin', 'web')->syncPermissions([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse($superadmin->hasPermissionTo('manage-user-approvals'));
        $this->assertTrue($superadmin->can('manage-user-approvals'));

        Gate::define('arbitrary-admin-ability', fn () => false);
        $this->assertTrue($superadmin->can('arbitrary-admin-ability'));
        $this->assertFalse($admin->can('arbitrary-admin-ability'));

        $this->assertFalse($admin->can('manage-user-approvals'));
        $this->assertTrue($superadmin->can('update', new NotificationRecipient));
    }
}
