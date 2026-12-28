<?php

namespace Tests\Feature;

use App\Livewire\Settings\Permissions\Create as PermissionsCreate;
use App\Livewire\Settings\Permissions\Edit as PermissionsEdit;
use App\Livewire\Settings\Permissions\Index as PermissionsIndex;
use App\Livewire\Settings\Permissions\Show as PermissionsShow;
use App\Livewire\Settings\Roles\Create as RolesCreate;
use App\Livewire\Settings\Roles\Edit as RolesEdit;
use App\Livewire\Settings\Roles\Index as RolesIndex;
use App\Livewire\Settings\Roles\Show as RolesShow;
use App\Livewire\Settings\Users\Index as UsersIndex;
use App\Models\User;
use App\Support\ModelPermissions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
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
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function lastToast(): array
    {
        $toasts = session()->get('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    public function test_guest_and_regular_admin_cannot_access_settings_resources(): void
    {
        $this->get('/settings/roles')->assertRedirect('/login');
        $this->get('/settings/roles/create')->assertRedirect('/login');
        $this->get('/settings/permissions')->assertRedirect('/login');
        $this->get('/settings/users')->assertRedirect('/login');

        $admin = $this->user('admin');
        $role = Role::findByName('user', 'web');
        $permission = Permission::findByName('view-any-email-notifications', 'web');

        $this->actingAs($admin)->get('/settings/roles')->assertRedirect(route('documents.index'));
        $this->assertSame('Akses ditolak. Pengaturan hanya dapat diakses oleh Superadmin.', $this->lastToast()['description'] ?? null);
        $this->assertSame('error', $this->lastToast()['category'] ?? null);
        $this->actingAs($admin)->get('/settings/users')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/permissions')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/roles/create')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/roles/'.$role->id)->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/roles/'.$role->id.'/edit')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/permissions/create')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/permissions/'.$permission->id)->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/permissions/'.$permission->id.'/edit')->assertRedirect(route('documents.index'));

        Livewire::actingAs($admin)->test(RolesIndex::class)->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(RolesCreate::class)->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(RolesShow::class, ['role' => $role])->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(RolesEdit::class, ['role' => $role])->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(PermissionsIndex::class)->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(PermissionsCreate::class)->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(PermissionsShow::class, ['permission' => $permission])->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)->test(PermissionsEdit::class, ['permission' => $permission])->assertRedirect(route('documents.index'));
    }

    public function test_settings_access_mutations_are_denied_when_authorization_is_lost_after_mount(): void
    {
        $superadmin = $this->user('superadmin');
        $admin = $this->user('admin');
        $customRole = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $customPermission = Permission::create(['name' => 'view-audit-logs', 'guard_name' => 'web']);

        $this->actingAs($superadmin);
        $roleCreate = Livewire::test(RolesCreate::class)->set('name', 'intruder-role');
        $roleEdit = Livewire::test(RolesEdit::class, ['role' => $customRole])->set('name', 'intruder-rename');
        $roleIndex = Livewire::test(RolesIndex::class);
        $permissionCreate = Livewire::test(PermissionsCreate::class)->set('name', 'intruder-permission');
        $permissionEdit = Livewire::test(PermissionsEdit::class, ['permission' => $customPermission])->set('name', 'intruder-permission-rename');
        $permissionIndex = Livewire::test(PermissionsIndex::class);

        $this->actingAs($admin);

        $roleCreate->call('save')->assertRedirect(route('documents.index'));
        $roleEdit->call('save')->assertRedirect(route('documents.index'));
        $roleIndex->call('delete', $customRole->id)->assertRedirect(route('documents.index'));
        $permissionCreate->call('save')->assertRedirect(route('documents.index'));
        $permissionEdit->call('save')->assertRedirect(route('documents.index'));
        $permissionIndex->call('delete', $customPermission->id)->assertRedirect(route('documents.index'));

        $this->assertDatabaseMissing('roles', ['name' => 'intruder-role']);
        $this->assertDatabaseHas('roles', ['id' => $customRole->id, 'name' => 'auditor']);
        $this->assertDatabaseMissing('permissions', ['name' => 'intruder-permission']);
        $this->assertDatabaseHas('permissions', ['id' => $customPermission->id, 'name' => 'view-audit-logs']);
        $this->assertSame('Akses ditolak. Pengaturan hanya dapat diakses oleh Superadmin.', $this->lastToast()['description'] ?? null);
    }

    public function test_settings_mutations_are_not_exposed_as_http_write_routes(): void
    {
        $superadmin = $this->user('superadmin');
        $role = Role::findByName('user', 'web');
        $permission = Permission::findByName('view-any-email-notifications', 'web');

        $this->actingAs($superadmin)->post('/settings/roles', ['name' => 'x'])->assertStatus(405);
        $this->actingAs($superadmin)->put('/settings/roles/'.$role->id, ['name' => 'x'])->assertStatus(405);
        $this->actingAs($superadmin)->delete('/settings/roles/'.$role->id)->assertStatus(405);
        $this->actingAs($superadmin)->post('/settings/permissions', ['name' => 'x'])->assertStatus(405);
        $this->actingAs($superadmin)->put('/settings/permissions/'.$permission->id, ['name' => 'x'])->assertStatus(405);
        $this->actingAs($superadmin)->delete('/settings/permissions/'.$permission->id)->assertStatus(405);
    }

    public function test_roles_index_shows_roles_permissions(): void
    {
        $superadmin = $this->user('superadmin');

        $this->actingAs($superadmin)->get('/settings/roles')
            ->assertOk()
            ->assertSeeLivewire(RolesIndex::class)
            ->assertSee('Peran');

        Livewire::actingAs($superadmin)->test(RolesIndex::class)
            ->assertViewHas('roles', fn ($roles) => array_column($roles, 'name') === ['admin', 'user']
                && $roles[0]['permissions_count'] === Role::findByName('admin', 'web')->permissions()->count())
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 40)
            ->assertViewHas('filters', fn ($filters) => $filters['q'] === '');

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'nomatch'])->test(RolesIndex::class)
            ->assertSet('q', 'nomatch')
            ->assertViewHas('roles', fn ($roles) => count($roles) === 0)
            ->assertViewHas('filters', fn ($filters) => $filters['q'] === 'nomatch');

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'admin'])->test(RolesIndex::class)
            ->assertViewHas('roles', fn ($roles) => array_column($roles, 'name') === ['admin']);

        // Only superadmin holds this permission, and superadmin is not listed.
        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'delete-users'])->test(RolesIndex::class)
            ->assertViewHas('roles', fn ($roles) => count($roles) === 0);

        Livewire::actingAs($superadmin)->withQueryParams([])->test(RolesIndex::class)
            ->call('sortBy', 'name')
            ->assertViewHas('roles', fn ($roles) => array_column($roles, 'name') === ['user', 'admin']);

        Livewire::actingAs($superadmin)->test(RolesIndex::class)
            ->set('q', 'nomatch')
            ->call('applyFilters')
            ->assertViewHas('roles', fn ($roles) => count($roles) === 0)
            ->call('resetFilters')
            ->assertSet('q', '')
            ->assertViewHas('roles', fn ($roles) => count($roles) === 2);
    }

    public function test_role_can_be_created_updated_and_viewed_with_permissions(): void
    {
        $superadmin = $this->user('superadmin');

        $this->actingAs($superadmin)->get('/settings/roles/create')
            ->assertOk()
            ->assertSeeLivewire(RolesCreate::class)
            ->assertSee('Tambah peran');

        Livewire::actingAs($superadmin)->test(RolesCreate::class)
            ->assertViewHas('permissionOptions', fn ($permissions) => count($permissions) === 40)
            ->set('name', 'auditor')
            ->set('permissions', ['view-any-email-notifications', 'create-agreements'])
            ->call('save')
            ->assertHasNoErrors();

        $role = Role::where('name', 'auditor')->firstOrFail();
        $this->assertSame('web', $role->guard_name);
        $this->assertTrue($role->hasPermissionTo('view-any-email-notifications'));
        $this->assertTrue($role->hasPermissionTo('create-agreements'));
        $this->assertSame('Peran berhasil ditambahkan.', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);

        $this->actingAs($superadmin)->get('/settings/roles/'.$role->id)
            ->assertOk()
            ->assertSeeLivewire(RolesShow::class)
            ->assertSee('auditor')
            ->assertSee('view-any-email-notifications')
            ->assertSee('create-agreements');

        Livewire::actingAs($superadmin)->test(RolesShow::class, ['role' => $role])
            ->assertViewHas('role', fn ($payload) => $payload['name'] === 'auditor'
                && $payload['is_protected'] === false
                && $payload['permissions'] === ['create-agreements', 'view-any-email-notifications']
                && $payload['users_count'] === 0);

        $this->actingAs($superadmin)->get('/settings/roles/'.$role->id.'/edit')
            ->assertOk()
            ->assertSeeLivewire(RolesEdit::class)
            ->assertSee('Ubah peran');

        Livewire::actingAs($superadmin)->test(RolesEdit::class, ['role' => $role])
            ->assertSet('name', 'auditor')
            ->assertSet('permissions', ['create-agreements', 'view-any-email-notifications'])
            ->set('name', 'reviewer')
            ->set('permissions', ['edit-agreements'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.roles.show', ['role' => $role->id]));

        $role->refresh();
        $this->assertSame('reviewer', $role->name);
        $this->assertTrue($role->hasPermissionTo('edit-agreements'));
        $this->assertFalse($role->hasPermissionTo('view-any-email-notifications'));
        $this->assertSame('Peran berhasil diperbarui.', $this->lastToast()['description'] ?? null);
    }

    public function test_role_show_lists_assigned_users(): void
    {
        $superadmin = $this->user('superadmin');
        $member = $this->user('user');
        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $member->syncRoles(['auditor']);

        Livewire::actingAs($superadmin)->test(RolesShow::class, ['role' => $auditor])
            ->assertViewHas('role', fn ($payload) => $payload['users_count'] === 1
                && $payload['users'][0]['id'] === $member->id
                && $payload['users'][0]['nama_lengkap'] === $member->nama_lengkap);

        $this->actingAs($superadmin)->get('/settings/roles/'.$auditor->id)
            ->assertOk()
            ->assertSee($member->nama_lengkap);
    }

    public function test_role_validation_and_unique_names_are_enforced(): void
    {
        $superadmin = $this->user('superadmin');

        Livewire::actingAs($superadmin)->test(RolesCreate::class)
            ->set('name', '')
            ->set('permissions', ['does-not-exist'])
            ->call('save')
            ->assertHasErrors(['name', 'permissions.0']);

        Livewire::actingAs($superadmin)->test(RolesCreate::class)
            ->set('name', 'admin')
            ->call('save')
            ->assertHasErrors(['name']);

        $this->assertSame(3, Role::count());

        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        Livewire::actingAs($superadmin)->test(RolesEdit::class, ['role' => $auditor])
            ->set('name', 'admin')
            ->set('permissions', ['does-not-exist'])
            ->call('save')
            ->assertHasErrors(['name', 'permissions.0']);

        $auditor->refresh();
        $this->assertSame('auditor', $auditor->name);
        $this->assertSame(0, $auditor->permissions()->count());
    }

    public function test_role_deletion_guards_built_in_and_assigned_roles(): void
    {
        $superadmin = $this->user('superadmin');
        $superRole = Role::findByName('superadmin', 'web');

        Livewire::actingAs($superadmin)->test(RolesIndex::class)
            ->call('delete', $superRole->id)
            ->assertRedirect(route('settings.roles.index'));
        $this->assertDatabaseHas('roles', ['id' => $superRole->id]);
        $this->assertSame('Peran bawaan tidak dapat dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('error', $this->lastToast()['category'] ?? null);

        $custom = Role::create(['name' => 'assigned-role', 'guard_name' => 'web']);
        $target = $this->user('admin');
        $target->syncRoles(['assigned-role']);

        Livewire::actingAs($superadmin)->test(RolesIndex::class)
            ->call('delete', $custom->id)
            ->assertRedirect(route('settings.roles.index'));
        $this->assertDatabaseHas('roles', ['id' => $custom->id]);
        $this->assertSame('Peran yang masih dipakai pengguna tidak dapat dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('error', $this->lastToast()['category'] ?? null);

        $empty = Role::create(['name' => 'empty-role', 'guard_name' => 'web']);
        Livewire::actingAs($superadmin)->test(RolesIndex::class)
            ->call('delete', $empty->id)
            ->assertRedirect(route('settings.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $empty->id]);
        $this->assertSame('Peran berhasil dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
    }

    public function test_protected_role_names_are_preserved_and_superadmin_always_gets_all_permissions(): void
    {
        $superadmin = $this->user('superadmin');
        $adminRole = Role::findByName('admin', 'web');
        $superRole = Role::findByName('superadmin', 'web');

        Livewire::actingAs($superadmin)->test(RolesEdit::class, ['role' => $adminRole])
            ->set('name', 'renamed-admin')
            ->set('permissions', ['view-any-email-notifications'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.roles.show', ['role' => $adminRole->id]));

        $adminRole->refresh();
        $this->assertSame('admin', $adminRole->name);
        $this->assertSame(['view-any-email-notifications'], $adminRole->permissions()->pluck('name')->all());

        Livewire::actingAs($superadmin)->test(RolesEdit::class, ['role' => $superRole])
            ->set('name', 'renamed-superadmin')
            ->set('permissions', ['view-any-email-notifications'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.roles.show', ['role' => $superRole->id]));

        $superRole->refresh();
        $this->assertSame('superadmin', $superRole->name);
        $this->assertEqualsCanonicalizing(
            ModelPermissions::names(),
            $superRole->permissions()->pluck('name')->all()
        );
    }

    public function test_permissions_index_shows_roles(): void
    {
        $superadmin = $this->user('superadmin');

        $this->actingAs($superadmin)->get('/settings/permissions?q=view-any-email')
            ->assertOk()
            ->assertSeeLivewire(PermissionsIndex::class)
            ->assertSee('Hak Akses')
            ->assertSee('view-any-email-notifications');

        Livewire::actingAs($superadmin)->test(PermissionsIndex::class)
            ->assertViewHas('paginator', fn ($paginator) => $paginator->total() === 40)
            ->assertViewHas('roles', fn ($roles) => count($roles) === 3)
            ->assertViewHas('filters', fn ($filters) => $filters['q'] === '');

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'nomatch'])->test(PermissionsIndex::class)
            ->assertSet('q', 'nomatch')
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 0)
            ->assertViewHas('filters', fn ($filters) => $filters['q'] === 'nomatch');

        // Superadmin is neither listed nor searchable; a permission only it holds stays protected.
        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'delete-users'])->test(PermissionsIndex::class)
            ->assertViewHas('permissions', fn ($permissions) => $permissions[0]['roles'] === []
                && $permissions[0]['roles_count'] === 1);
        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'superadmin'])->test(PermissionsIndex::class)
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 0);

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'create-smtp'])->test(PermissionsIndex::class)
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 1
                && $permissions[0]['name'] === 'create-smtp-settings');

        Livewire::actingAs($superadmin)->test(PermissionsIndex::class)
            ->set('q', 'nomatch')
            ->call('applyFilters')
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 0)
            ->call('resetFilters')
            ->assertSet('q', '')
            ->assertViewHas('paginator', fn ($paginator) => $paginator->total() === 40);
    }

    public function test_permission_can_be_created_updated_viewed_and_deleted(): void
    {
        $superadmin = $this->user('superadmin');

        $this->actingAs($superadmin)->get('/settings/permissions/create')
            ->assertOk()
            ->assertSeeLivewire(PermissionsCreate::class)
            ->assertSee('Tambah hak akses');

        Livewire::actingAs($superadmin)->test(PermissionsCreate::class)
            ->assertViewHas('roleOptions', fn ($roles) => count($roles) === 3)
            ->set('name', 'view-reports')
            ->set('roles', ['admin', 'user'])
            ->call('save')
            ->assertHasNoErrors();

        $permission = Permission::where('name', 'view-reports')->firstOrFail();
        $this->assertSame('web', $permission->guard_name);
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('view-reports'));
        $this->assertTrue(Role::findByName('user', 'web')->hasPermissionTo('view-reports'));
        $this->assertSame('Hak akses berhasil ditambahkan.', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);

        $adminUser = $this->user('admin');
        $regularUser = $this->user('user');

        $this->actingAs($superadmin)->get('/settings/permissions/'.$permission->id)
            ->assertOk()
            ->assertSeeLivewire(PermissionsShow::class)
            ->assertSee('view-reports')
            ->assertSee($adminUser->nama_lengkap);

        Livewire::actingAs($superadmin)->test(PermissionsShow::class, ['permission' => $permission])
            ->assertViewHas('permission', fn ($payload) => $payload['name'] === 'view-reports'
                && $payload['roles_count'] === 2
                && count($payload['roles']) === 2
                && count($payload['users']) === 2);

        $this->actingAs($superadmin)->get('/settings/permissions/'.$permission->id.'/edit')
            ->assertOk()
            ->assertSeeLivewire(PermissionsEdit::class)
            ->assertSee('Ubah hak akses');

        Livewire::actingAs($superadmin)->test(PermissionsEdit::class, ['permission' => $permission])
            ->assertSet('name', 'view-reports')
            ->assertSet('roles', ['admin', 'user'])
            ->set('name', 'view-audit-reports')
            ->set('roles', ['admin'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.permissions.show', ['permission' => $permission->id]));

        $permission->refresh();
        $this->assertSame('view-audit-reports', $permission->name);
        $this->assertTrue(Role::findByName('admin', 'web')->hasPermissionTo('view-audit-reports'));
        $this->assertFalse(Role::findByName('user', 'web')->hasPermissionTo('view-audit-reports'));
        $this->assertSame('Hak akses berhasil diperbarui.', $this->lastToast()['description'] ?? null);

        Livewire::actingAs($superadmin)->test(PermissionsIndex::class)
            ->call('delete', $permission->id)
            ->assertRedirect(route('settings.permissions.index'));
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
        $this->assertSame('Hak akses yang masih dipakai peran tidak dapat dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('error', $this->lastToast()['category'] ?? null);

        $permission->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($superadmin)->test(PermissionsIndex::class)
            ->call('delete', $permission->id)
            ->assertRedirect(route('settings.permissions.index'));
        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
        $this->assertSame('Hak akses berhasil dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
    }

    public function test_permission_validation_and_unique_names_are_enforced(): void
    {
        $superadmin = $this->user('superadmin');

        Livewire::actingAs($superadmin)->test(PermissionsCreate::class)
            ->set('name', '')
            ->set('roles', ['missing-role'])
            ->call('save')
            ->assertHasErrors(['name', 'roles.0']);

        Livewire::actingAs($superadmin)->test(PermissionsCreate::class)
            ->set('name', 'view-any-email-notifications')
            ->call('save')
            ->assertHasErrors(['name']);

        $this->assertSame(40, Permission::count());

        $permission = Permission::create(['name' => 'view-audit-logs', 'guard_name' => 'web']);
        Livewire::actingAs($superadmin)->test(PermissionsEdit::class, ['permission' => $permission])
            ->set('name', 'view-any-email-notifications')
            ->set('roles', ['missing-role'])
            ->call('save')
            ->assertHasErrors(['name', 'roles.0']);

        $permission->refresh();
        $this->assertSame('view-audit-logs', $permission->name);
        $this->assertSame(0, $permission->roles()->count());
    }

    public function test_import_adds_model_permissions_once_and_keeps_existing_ones(): void
    {
        Permission::query()->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('view-agreements', 'web')->assignRole('admin');
        $before = Permission::count();
        $component = Livewire::actingAs($this->user())->test(PermissionsIndex::class)->call('import');

        // 8 models x 5 actions, one of which already existed.
        $this->assertSame($before + 39, Permission::count());
        $this->assertSame('39 hak akses diimpor. 1 sudah ada dan dilewati.', $this->lastToast()['description']);
        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('view-agreements'));
        foreach (['view-any-users', 'view-users', 'create-users', 'edit-users', 'delete-users', 'view-any-agreement-histories'] as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name, 'guard_name' => 'web']);
        }

        session()->forget('toasts');
        $component->call('import');
        $this->assertSame($before + 39, Permission::count());
        $this->assertSame('Tidak ada hak akses baru. 40 hak akses sudah ada.', $this->lastToast()['description']);
    }

    public function test_bulk_delete_skips_rows_that_cannot_be_deleted(): void
    {
        $actor = $this->user();
        $member = $this->user('user');
        $unused = Role::create(['name' => 'unused', 'guard_name' => 'web']);
        // One screen of permissions, so both rows are selectable.
        Permission::query()->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $orphan = Permission::create(['name' => 'orphan', 'guard_name' => 'web']);
        $used = Permission::create(['name' => 'view-agreements', 'guard_name' => 'web'])->assignRole('admin');

        Livewire::actingAs($actor)->test(RolesIndex::class)
            ->set('selected', [(string) $unused->id, (string) Role::findByName('user')->id])
            ->call('bulkDelete')
            ->assertSet('selected', []);
        $this->assertDatabaseMissing('roles', ['name' => 'unused']);
        $this->assertDatabaseHas('roles', ['name' => 'user']);

        Livewire::actingAs($actor)->test(PermissionsIndex::class)
            ->set('selected', [(string) $orphan->id, (string) $used->id])
            ->call('bulkDelete');
        $this->assertDatabaseMissing('permissions', ['name' => 'orphan']);
        $this->assertDatabaseHas('permissions', ['name' => 'view-agreements']);

        Livewire::actingAs($actor)->test(UsersIndex::class)
            ->set('selected', [$actor->uuid, $member->uuid])
            ->call('bulkDelete');
        $this->assertModelExists($actor);
        $this->assertModelMissing($member);
    }
}

