<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_roles_permissions_and_maps_legacy_roles_idempotently(): void
    {
        $superadmin = User::create([
            'nama_lengkap' => 'Super Admin',
            'kode_singkatan' => 'SA',
            'password' => 'secret123',
            'role' => 'superadmin',
            'status' => 'approved',
        ]);
        $admin = User::create([
            'nama_lengkap' => 'Admin User',
            'kode_singkatan' => 'ADM',
            'password' => 'secret123',
            'role' => 'admin',
            'status' => 'approved',
        ]);
        $user = User::create([
            'nama_lengkap' => 'Regular User',
            'kode_singkatan' => 'USR',
            'password' => 'secret123',
            'role' => 'user',
            'status' => 'approved',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $allPermissions = [
            'manage-agreements',
            'import-agreements',
            'export-agreements',
            'view-notifications',
            'manage-notification-recipients',
            'use-drafting-review-doc-type',
            'fill-document-number',
            'manage-departments',
            'manage-document-types',
            'manage-user-approvals',
            'manage-smtp-settings',
            'run-notification-scan',
            'clear-all-notification-logs',
        ];

        $this->assertSame(3, Role::count());
        $this->assertSame(13, Permission::count());
        $this->assertEqualsCanonicalizing($allPermissions, Permission::pluck('name')->all());

        $this->assertEqualsCanonicalizing($allPermissions, Role::findByName('superadmin')->permissions->pluck('name')->all());

        $adminPermissions = array_values(array_diff($allPermissions, ['manage-user-approvals']));
        $this->assertEqualsCanonicalizing($adminPermissions, Role::findByName('admin')->permissions->pluck('name')->all());

        $this->assertEqualsCanonicalizing([
            'manage-agreements',
            'import-agreements',
            'export-agreements',
            'view-notifications',
            'manage-notification-recipients',
        ], Role::findByName('user')->permissions->pluck('name')->all());

        $this->assertTrue($superadmin->fresh()->hasRole('superadmin'));
        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $this->assertTrue($user->fresh()->hasRole('user'));

        $this->assertSame('superadmin', $superadmin->fresh()->role);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('user', $user->fresh()->role);
    }
}
