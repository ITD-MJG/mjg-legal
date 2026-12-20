<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsResourcesTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'superadmin'): User
    {
        self::$seq++;
        $user = User::create([
            'nama_lengkap' => 'Settings User '.self::$seq,
            'kode_singkatan' => 'SU'.self::$seq,
            'email' => 'settings'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_guest_and_regular_admin_cannot_access_settings_resources(): void
    {
        $this->get('/settings/roles')->assertRedirect('/login');
        $this->get('/settings/permissions')->assertRedirect('/login');
        $this->get('/settings/users')->assertRedirect('/login');

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/settings/roles')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/users')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/permissions')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/roles/create')->assertRedirect(route('documents.index'));
    }

    public function test_roles_index_shows_roles_permissions_and_summary(): void
    {
        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/settings/roles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Roles/Index')
                ->has('roles', 3)
                ->has('permissions', 13)
                ->where('summary.total_roles', 3)
                ->where('summary.protected_roles', 3)
                ->where('summary.custom_roles', 0)
                ->where('summary.total_permissions', 13)
                ->where('filters.q', '')
            );

        $this->actingAs($superadmin)->get('/settings/roles?q=nomatch')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Roles/Index')
                ->has('roles', 0)
            );

        $this->actingAs($superadmin)->get('/settings/roles?q=admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Roles/Index')
                ->has('roles', 2)
            );
    }

    public function test_role_can_be_created_updated_and_viewed_with_permissions(): void
    {
        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/settings/roles/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Settings/Roles/Create')->has('permissions', 13));

        $response = $this->actingAs($superadmin)->post('/settings/roles', [
            'name' => 'auditor',
            'permissions' => ['view-notifications', 'export-agreements'],
        ]);

        $role = Role::where('name', 'auditor')->firstOrFail();
        $response->assertRedirect('/settings/roles/'.$role->id);
        $this->assertTrue($role->hasPermissionTo('view-notifications'));
        $this->assertTrue($role->hasPermissionTo('export-agreements'));

        $this->actingAs($superadmin)->get('/settings/roles/'.$role->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Roles/Show')
                ->where('role.name', 'auditor')
                ->where('role.is_protected', false)
                ->where('role.permissions', ['export-agreements', 'view-notifications'])
            );

        $this->actingAs($superadmin)->get('/settings/roles/'.$role->id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Settings/Roles/Edit')->where('role.name', 'auditor'));

        $this->actingAs($superadmin)->put('/settings/roles/'.$role->id, [
            'name' => 'reviewer',
            'permissions' => ['fill-document-number'],
        ])->assertRedirect('/settings/roles/'.$role->id);

        $role->refresh();
        $this->assertSame('reviewer', $role->name);
        $this->assertTrue($role->hasPermissionTo('fill-document-number'));
        $this->assertFalse($role->hasPermissionTo('view-notifications'));
    }

    public function test_role_deletion_guards_built_in_and_assigned_roles(): void
    {
        $superadmin = $this->user('superadmin');
        $superRole = Role::findByName('superadmin', 'web');
        $this->actingAs($superadmin)->delete('/settings/roles/'.$superRole->id)->assertRedirect('/settings/roles');
        $this->assertDatabaseHas('roles', ['id' => $superRole->id]);

        $custom = Role::create(['name' => 'assigned-role', 'guard_name' => 'web']);
        $target = $this->user('admin');
        $target->syncRoles(['assigned-role']);
        $this->actingAs($superadmin)->delete('/settings/roles/'.$custom->id)->assertRedirect('/settings/roles');
        $this->assertDatabaseHas('roles', ['id' => $custom->id]);

        $empty = Role::create(['name' => 'empty-role', 'guard_name' => 'web']);
        $this->actingAs($superadmin)->delete('/settings/roles/'.$empty->id)->assertRedirect('/settings/roles');
        $this->assertDatabaseMissing('roles', ['id' => $empty->id]);
    }

    public function test_permissions_index_shows_roles_and_summary(): void
    {
        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/settings/permissions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Permissions/Index')
                ->has('permissions', 13)
                ->has('roles', 3)
                ->where('summary.total_permissions', 13)
                ->where('summary.total_roles', 3)
                ->where('filters.q', '')
            );
    }

    public function test_permission_can_be_created_updated_viewed_and_deleted(): void
    {
        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/settings/permissions/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Settings/Permissions/Create')->has('roles', 3));

        $response = $this->actingAs($superadmin)->post('/settings/permissions', [
            'name' => 'view-reports',
            'roles' => ['admin', 'user'],
        ]);

        $permission = Permission::where('name', 'view-reports')->firstOrFail();
        $response->assertRedirect('/settings/permissions/'.$permission->id);
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('view-reports'));
        $this->assertTrue(Role::findByName('user', 'web')->hasPermissionTo('view-reports'));

        $this->actingAs($superadmin)->get('/settings/permissions/'.$permission->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Permissions/Show')
                ->where('permission.name', 'view-reports')
                ->where('permission.roles_count', 2)
                ->has('permission.roles', 2)
            );

        $this->actingAs($superadmin)->put('/settings/permissions/'.$permission->id, [
            'name' => 'view-audit-reports',
            'roles' => ['admin'],
        ])->assertRedirect('/settings/permissions/'.$permission->id);

        $permission->refresh();
        $this->assertSame('view-audit-reports', $permission->name);
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('view-audit-reports'));
        $this->assertFalse(Role::findByName('user', 'web')->hasPermissionTo('view-audit-reports'));

        $this->actingAs($superadmin)->delete('/settings/permissions/'.$permission->id)->assertRedirect('/settings/permissions');
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);

        $permission->syncRoles([]);
        $this->actingAs($superadmin)->delete('/settings/permissions/'.$permission->id)->assertRedirect('/settings/permissions');
        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
    }
}
