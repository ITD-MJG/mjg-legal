<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModelPermissions;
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

        $allPermissions = ModelPermissions::names();

        $this->assertSame(3, Role::count());
        $this->assertEqualsCanonicalizing($allPermissions, Permission::pluck('name')->all());
        $this->assertEqualsCanonicalizing($allPermissions, $this->permissionsOf('superadmin'));

        $adminPermissions = array_values(array_filter($allPermissions, fn ($name) => ! str_ends_with($name, '-users')));
        $this->assertEqualsCanonicalizing($adminPermissions, $this->permissionsOf('admin'));
        $this->assertEqualsCanonicalizing(RolesAndPermissionsSeeder::USER_PERMISSIONS, $this->permissionsOf('user'));

        $this->assertTrue($superadmin->fresh()->hasRole('superadmin'));
        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $this->assertTrue($user->fresh()->hasRole('user'));

        $this->assertSame('superadmin', $superadmin->fresh()->role);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_migration_replaces_custom_permissions_without_changing_role_access(): void
    {
        $old = [
            'manage-agreements', 'import-agreements', 'export-agreements', 'view-notifications',
            'use-drafting-review-doc-type', 'fill-document-number', 'manage-departments',
            'manage-document-types', 'manage-user-approvals', 'manage-smtp-settings',
            'run-notification-scan', 'clear-all-notification-logs', 'manage-notification-recipients',
        ];
        foreach ([...$old, 'view-audit-logs'] as $name) {
            Permission::create(['name' => $name, 'guard_name' => 'web']);
        }
        Role::create(['name' => 'superadmin', 'guard_name' => 'web'])->givePermissionTo($old);
        Role::create(['name' => 'admin', 'guard_name' => 'web'])->givePermissionTo(array_diff($old, ['manage-user-approvals']));
        Role::create(['name' => 'user', 'guard_name' => 'web'])->givePermissionTo(array_slice($old, 0, 4));
        $auditor = User::create([
            'nama_lengkap' => 'Auditor', 'kode_singkatan' => 'AUD', 'password' => 'secret123',
            'role' => 'user', 'status' => 'approved',
        ]);
        $auditor->givePermissionTo('manage-smtp-settings');

        $migration = require database_path('migrations/2026_12_24_000001_replace_custom_permissions_with_model_permissions.php');
        $migration->up();
        $migration->up();

        $this->assertEqualsCanonicalizing(
            [...ModelPermissions::names(), 'view-audit-logs'],
            Permission::pluck('name')->all()
        );
        $this->assertEqualsCanonicalizing(ModelPermissions::names(), $this->permissionsOf('superadmin'));
        $this->assertEqualsCanonicalizing(RolesAndPermissionsSeeder::USER_PERMISSIONS, $this->permissionsOf('user'));

        $admin = Role::findByName('admin');
        foreach (['edit-agreements', 'delete-companies', 'edit-departments', 'create-document-types', 'edit-smtp-settings', 'create-email-notifications', 'delete-email-notifications'] as $name) {
            $this->assertTrue($admin->hasPermissionTo($name), $name);
        }
        $this->assertSame([], preg_grep('/-users$/', $this->permissionsOf('admin')));
        $this->assertTrue($auditor->fresh()->hasDirectPermission('edit-smtp-settings'));
        $this->assertTrue($auditor->fresh()->hasRole('user'));
    }

    /**
     * @return list<string>
     */
    private function permissionsOf(string $role): array
    {
        return Role::findByName($role)->permissions()->pluck('name')->all();
    }
}
