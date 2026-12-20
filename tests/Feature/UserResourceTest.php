<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'superadmin', array $overrides = []): User
    {
        self::$seq++;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Resource User '.self::$seq,
            'kode_singkatan' => 'RU'.self::$seq,
            'email' => 'resource'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    public function test_guest_and_regular_admin_cannot_access_user_resource(): void
    {
        $this->get('/settings/users')->assertRedirect('/login');
        $this->get('/settings/users/create')->assertRedirect('/login');

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/settings/users')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/users/create')->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->post('/settings/users', [])->assertRedirect(route('documents.index'));
    }

    public function test_users_index_shows_summary_and_supports_search_and_filters(): void
    {
        $superadmin = $this->user('superadmin', ['nama_lengkap' => 'Siti Super']);
        $admin = $this->user('admin', ['nama_lengkap' => 'Budi Admin', 'kode_singkatan' => 'BUDI']);
        $this->user('user', ['nama_lengkap' => 'Citra Pending', 'kode_singkatan' => 'CITRA', 'status' => 'pending']);

        $this->actingAs($superadmin)->get('/settings/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Index')
                ->has('users', 3)
                ->has('roles', 3)
                ->where('summary.total_users', 3)
                ->where('summary.approved_users', 2)
                ->where('summary.pending_users', 1)
                ->where('summary.total_roles', 3)
                ->where('filters.q', '')
                ->where('filters.role', '')
                ->where('filters.status', '')
            );

        $this->actingAs($superadmin)->get('/settings/users?status=pending')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Index')
                ->has('users', 1)
                ->where('users.0.kode_singkatan', 'CITRA')
                ->where('filters.status', 'pending')
            );

        $this->actingAs($superadmin)->get('/settings/users?role=admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Index')
                ->has('users', 1)
                ->where('users.0.kode_singkatan', $admin->kode_singkatan)
            );

        $this->actingAs($superadmin)->get('/settings/users?q=Budi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Index')
                ->has('users', 1)
                ->where('users.0.nama_lengkap', 'Budi Admin')
            );

        $this->actingAs($superadmin)->get('/settings/users?q=nomatch')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Index')
                ->has('users', 0)
            );
    }

    public function test_user_can_be_created_and_shown_with_role_and_permission_relationships(): void
    {
        $superadmin = $this->user('superadmin');
        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $permission = Permission::findByName('view-notifications', 'web');
        $auditor->syncPermissions([$permission->name]);

        $this->actingAs($superadmin)->get('/settings/users/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Create')
                ->has('roles', 4)
                ->where('statuses', ['approved', 'pending', 'rejected'])
            );

        $response = $this->actingAs($superadmin)->post('/settings/users', [
            'nama_lengkap' => 'Dewi Auditor',
            'kode_singkatan' => 'dwi1',
            'email' => 'DEWI@example.test',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
            'role' => 'auditor',
            'departemen_default' => 'legal',
            'allowed_departments' => 'legal, corp',
            'status' => 'approved',
        ]);

        $created = User::where('kode_singkatan', 'DWI1')->firstOrFail();
        $response->assertRedirect('/settings/users/'.$created->uuid);
        $this->assertSame('dewi@example.test', $created->email);
        $this->assertSame('LEGAL', $created->departemen_default);
        $this->assertSame('LEGAL, CORP', $created->allowed_departments);
        $this->assertSame('user', $created->role);
        $this->assertTrue($created->hasRole('auditor'));
        $this->assertTrue(Hash::check('secret123', $created->password));

        $this->actingAs($superadmin)->get('/settings/users/'.$created->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Show')
                ->where('user.nama_lengkap', 'Dewi Auditor')
                ->where('user.kode_singkatan', 'DWI1')
                ->where('user.role', 'user')
                ->where('user.roles.0.name', 'auditor')
                ->where('user.permissions_count', 1)
                ->where('user.permissions.0.name', 'view-notifications')
            );

        $this->actingAs($superadmin)->post('/settings/users', [
            'nama_lengkap' => 'Duplicate Code',
            'kode_singkatan' => 'DWI1',
            'email' => 'other@example.test',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
            'role' => 'auditor',
            'departemen_default' => 'ALL',
            'status' => 'approved',
        ])->assertSessionHasErrors('kode_singkatan');
    }

    public function test_user_can_be_updated_and_deleted_with_current_account_guard(): void
    {
        $superadmin = $this->user('superadmin');
        $target = $this->user('admin', ['nama_lengkap' => 'Target Admin', 'kode_singkatan' => 'TGT1']);
        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $auditor->syncPermissions(['view-notifications']);

        $this->actingAs($superadmin)->get('/settings/users/'.$target->id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Users/Edit')
                ->where('user.kode_singkatan', 'TGT1')
                ->has('roles', 4)
            );

        $this->actingAs($superadmin)->put('/settings/users/'.$target->id, [
            'nama_lengkap' => 'Target Updated',
            'email' => 'target.updated@example.test',
            'password' => '',
            'password_confirm' => '',
            'role' => 'auditor',
            'departemen_default' => 'finance',
            'allowed_departments' => '',
            'status' => 'pending',
        ])->assertRedirect('/settings/users/'.$target->uuid);

        $target->refresh();
        $this->assertSame('Target Updated', $target->nama_lengkap);
        $this->assertSame('TGT1', $target->kode_singkatan);
        $this->assertSame('target.updated@example.test', $target->email);
        $this->assertSame('FINANCE', $target->departemen_default);
        $this->assertNull($target->allowed_departments);
        $this->assertSame('pending', $target->status);
        $this->assertSame('user', $target->role);
        $this->assertTrue($target->hasRole('auditor'));
        $this->assertTrue(Hash::check('secret123', $target->password));

        $this->actingAs($superadmin)->put('/settings/users/'.$target->id, [
            'nama_lengkap' => 'Target Updated',
            'email' => 'target.updated@example.test',
            'password' => 'newpass123',
            'password_confirm' => 'newpass123',
            'role' => 'admin',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'status' => 'approved',
        ])->assertRedirect('/settings/users/'.$target->uuid);

        $target->refresh();
        $this->assertSame('admin', $target->role);
        $this->assertTrue($target->hasRole('admin'));
        $this->assertTrue(Hash::check('newpass123', $target->password));

        $this->actingAs($superadmin)->delete('/settings/users/'.$superadmin->id)
            ->assertRedirect('/settings/users');
        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);

        $this->actingAs($superadmin)->delete('/settings/users/'.$target->id)
            ->assertRedirect('/settings/users');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}
