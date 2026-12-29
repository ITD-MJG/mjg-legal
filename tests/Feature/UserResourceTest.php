<?php

namespace Tests\Feature;

use App\Livewire\Settings\Users\Create as UsersCreate;
use App\Livewire\Settings\Users\Edit as UsersEdit;
use App\Livewire\Settings\Users\Index as UsersIndex;
use App\Livewire\Settings\Users\Show as UsersShow;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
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

        foreach (['LEGAL', 'CORP'] as $code) {
            Department::create(['kode_dept' => $code, 'nama_dept' => $code]);
        }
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
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function lastToast(): array
    {
        $toasts = session()->get('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    private function createPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Dewi Auditor',
            'kode_singkatan' => 'dwi1',
            'email' => 'DEWI@example.test',
            'role' => 'auditor',
            'departemen_default' => 'legal',
        ], $overrides);
    }

    private function fillCreate(object $component, array $payload): object
    {
        foreach ([
            'nama_lengkap',
            'kode_singkatan',
            'email',
            'role',
            'departemen_default',
        ] as $field) {
            $component->set($field, $payload[$field] ?? '');
        }

        return $component;
    }

    public function test_guest_and_regular_admin_cannot_access_user_resource(): void
    {
        $this->get('/settings/users')->assertRedirect('/login');

        $admin = $this->user('admin');
        $target = $this->user('user', ['kode_singkatan' => 'TGTA']);

        $this->actingAs($admin)->get('/settings/users')
            ->assertRedirect(route('documents.index'));
        $this->assertSame('Akses ditolak. Anda tidak memiliki izin mengelola pengguna.', $this->lastToast()['description'] ?? null);

        $this->actingAs($admin)->get('/settings/users/'.$target->uuid)
            ->assertRedirect(route('documents.index'));
        $this->actingAs($admin)->get('/settings/users/'.$target->uuid.'/edit')
            ->assertRedirect(route('documents.index'));

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)
            ->test(UsersCreate::class)
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($admin)
            ->test(UsersEdit::class, ['user' => $target])
            ->assertRedirect(route('documents.index'));
    }

    public function test_user_mutations_are_denied_when_authorization_is_lost_after_mount(): void
    {
        $superadmin = $this->user('superadmin');
        $admin = $this->user('admin');
        $target = $this->user('user', ['kode_singkatan' => 'TGTB', 'nama_lengkap' => 'Guarded Target']);

        $this->actingAs($superadmin);
        $create = $this->fillCreate(Livewire::test(UsersCreate::class), $this->createPayload(['kode_singkatan' => 'NOPE']));
        $this->actingAs($admin);
        $create->call('save')->assertRedirect(route('documents.index'));
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'NOPE']);
        $this->assertSame('Akses ditolak. Anda tidak memiliki izin mengelola pengguna.', $this->lastToast()['description'] ?? null);

        $this->actingAs($superadmin);
        $edit = Livewire::test(UsersEdit::class, ['user' => $target]);
        $edit->set('nama_lengkap', 'Hacked Name');
        $this->actingAs($admin);
        $edit->call('save')->assertRedirect(route('documents.index'));
        $this->assertSame('Guarded Target', $target->fresh()->nama_lengkap);

        $this->actingAs($superadmin);
        $index = Livewire::test(UsersIndex::class);
        $this->actingAs($admin);
        $index->call('delete', $target->uuid)->assertRedirect(route('documents.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_users_index_supports_search_and_filters(): void
    {
        $superadmin = $this->user('superadmin', ['nama_lengkap' => 'Siti Super']);
        $admin = $this->user('admin', ['nama_lengkap' => 'Budi Admin', 'kode_singkatan' => 'BUDI']);
        $this->user('user', ['nama_lengkap' => 'Citra Pending', 'kode_singkatan' => 'CITRA', 'status' => 'pending']);

        $this->actingAs($superadmin)->get('/settings/users')
            ->assertOk()
            ->assertSeeLivewire(UsersIndex::class)
            ->assertSee('Pengguna');

        Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => array_column($users, 'nama_lengkap') === ['Budi Admin', 'Citra Pending'])
            ->assertViewHas('roles', fn ($roles) => array_column($roles, 'name') === ['admin', 'drafting', 'user'])
            ->assertViewHas('filters', fn ($filters) => $filters['q'] === ''
                && $filters['role'] === ''
                && $filters['status'] === '');

        Livewire::actingAs($superadmin)->withQueryParams(['status' => 'pending'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 1
                && $users[0]['kode_singkatan'] === 'CITRA')
            ->assertSet('status', 'pending')
            ->assertViewHas('filters', fn ($filters) => $filters['status'] === 'pending');

        Livewire::actingAs($superadmin)->withQueryParams(['role' => 'admin'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 1
                && $users[0]['kode_singkatan'] === $admin->kode_singkatan);

        Livewire::actingAs($superadmin)->withQueryParams(['role' => 'superadmin'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 2)
            ->assertViewHas('filters', fn ($filters) => $filters['role'] === '');

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'Siti'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 0);

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'Budi'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 1
                && $users[0]['nama_lengkap'] === 'Budi Admin');

        Livewire::actingAs($superadmin)->withQueryParams(['q' => 'nomatch'])->test(UsersIndex::class)
            ->assertViewHas('users', fn ($users) => count($users) === 0);
    }

    public function test_user_can_be_created_and_shown_with_role_and_permission_relationships(): void
    {
        $superadmin = $this->user('superadmin');
        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $permission = Permission::findByName('view-any-email-notifications', 'web');
        $auditor->syncPermissions([$permission->name]);

        $this->actingAs($superadmin)->get('/settings/users')
            ->assertOk()
            ->assertSeeLivewire(UsersCreate::class)
            ->assertSee('Tambah pengguna');

        Livewire::actingAs($superadmin)->test(UsersCreate::class)
            ->assertViewHas('roles', fn ($roles) => count($roles) === 5);

        $component = $this->fillCreate(Livewire::actingAs($superadmin)->test(UsersCreate::class), $this->createPayload());
        $component->call('save');

        $created = User::where('kode_singkatan', 'DWI1')->firstOrFail();
        $component->assertRedirect(route('settings.users.index'));
        $this->assertSame('dewi@example.test', $created->email);
        $this->assertSame('LEGAL', $created->departemen_default);
        $this->assertSame('approved', $created->status);
        $this->assertSame('user', $created->role);
        $this->assertTrue($created->hasRole('auditor'));
        $this->assertTrue(Hash::check(User::DEFAULT_PASSWORD, $created->password));
        $this->assertSame('Pengguna berhasil ditambahkan dengan kata sandi bawaan Legal2026!', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);

        $this->actingAs($superadmin)->get('/settings/users/'.$created->id)
            ->assertOk()
            ->assertSeeLivewire(UsersShow::class)
            ->assertSee('Dewi Auditor')
            ->assertSee('DWI1')
            ->assertSee('auditor')
            ->assertSee('view-any-email-notifications');

        Livewire::actingAs($superadmin)->test(UsersShow::class, ['user' => $created])
            ->assertViewHas('permissions', fn ($permissions) => $permissions->count() === 1
                && $permissions->first()->name === 'view-any-email-notifications');

        $duplicate = $this->fillCreate(
            Livewire::actingAs($superadmin)->test(UsersCreate::class),
            $this->createPayload([
                'nama_lengkap' => 'Duplicate Code',
                'kode_singkatan' => 'DWI1',
                'email' => 'other@example.test',
            ])
        );
        $duplicate->call('save')->assertHasErrors(['kode_singkatan']);
        $this->assertSame(1, User::where('kode_singkatan', 'DWI1')->count());
    }

    public function test_create_user_validation_errors_are_reported_on_the_component(): void
    {
        $superadmin = $this->user('superadmin');

        $component = $this->fillCreate(Livewire::actingAs($superadmin)->test(UsersCreate::class), [
            'nama_lengkap' => '',
            'kode_singkatan' => 'A',
            'email' => 'not-an-email',
            'role' => 'missing-role',
            'departemen_default' => str_repeat('D', 51),
        ]);

        $component->call('save')->assertHasErrors([
            'nama_lengkap',
            'kode_singkatan',
            'email',
            'role',
            'departemen_default',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'not-an-email']);
    }

    public function test_user_can_be_updated_and_deleted_with_current_account_guard(): void
    {
        $superadmin = $this->user('superadmin');
        $target = $this->user('admin', ['nama_lengkap' => 'Target Admin', 'kode_singkatan' => 'TGT1']);
        $auditor = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $auditor->syncPermissions(['view-any-email-notifications']);

        $this->actingAs($superadmin)->get('/settings/users/'.$target->id.'/edit')
            ->assertOk()
            ->assertSeeLivewire(UsersEdit::class)
            ->assertSee('TGT1')
            ->assertSee('Target Admin');

        Livewire::actingAs($superadmin)->test(UsersEdit::class, ['user' => $target])
            ->assertViewHas('roles', fn ($roles) => count($roles) === 5)
            ->assertSet('role', 'admin');

        $edit = Livewire::actingAs($superadmin)->test(UsersEdit::class, ['user' => $target]);
        $edit->set('nama_lengkap', 'Target Updated')
            ->set('email', 'target.updated@example.test')
            ->set('role', 'auditor')
            ->set('departemen_default', 'finance')
            ->call('save')
            ->assertRedirect(route('settings.users.show', ['user' => $target->uuid]));

        $target->refresh();
        $this->assertSame('Target Updated', $target->nama_lengkap);
        $this->assertSame('TGT1', $target->kode_singkatan);
        $this->assertSame('target.updated@example.test', $target->email);
        $this->assertSame('FINANCE', $target->departemen_default);
        $this->assertSame('user', $target->role);
        $this->assertTrue($target->hasRole('auditor'));
        $this->assertTrue(Hash::check('secret123', $target->password));
        $this->assertSame('Pengguna berhasil diperbarui.', $this->lastToast()['description'] ?? null);

        $edit = Livewire::actingAs($superadmin)->test(UsersEdit::class, ['user' => $target]);
        $edit->set('nama_lengkap', 'Target Updated')
            ->set('email', 'target.updated@example.test')
            ->set('role', 'admin')
            ->set('departemen_default', 'ALL')
            ->call('save')
            ->assertRedirect(route('settings.users.show', ['user' => $target->uuid]));

        $target->refresh();
        $this->assertSame('admin', $target->role);
        $this->assertTrue($target->hasRole('admin'));
        $this->assertTrue(Hash::check('secret123', $target->password));

        Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->call('delete', $superadmin->uuid)
            ->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
        $this->assertSame('Anda tidak dapat menghapus akun yang sedang Anda gunakan.', $this->lastToast()['description'] ?? null);
        $this->assertSame('error', $this->lastToast()['category'] ?? null);

        Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->call('delete', $target->uuid)
            ->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertSame('Pengguna berhasil dihapus.', $this->lastToast()['description'] ?? null);
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
    }

    public function test_edit_user_validation_and_duplicate_email_are_rejected(): void
    {
        $superadmin = $this->user('superadmin', ['email' => 'root@example.test']);
        $other = $this->user('user', ['email' => 'taken@example.test']);
        $target = $this->user('admin', ['kode_singkatan' => 'TGT2', 'nama_lengkap' => 'Original Name']);

        $component = Livewire::actingAs($superadmin)->test(UsersEdit::class, ['user' => $target]);
        $component->set('nama_lengkap', '')
            ->set('email', 'taken@example.test')
            ->set('role', 'missing-role')
            ->set('departemen_default', str_repeat('D', 51))
            ->call('save')
            ->assertHasErrors([
                'nama_lengkap',
                'email',
                'role',
                'departemen_default',
            ]);

        $target->refresh();
        $this->assertSame('Original Name', $target->nama_lengkap);
        $this->assertSame('TGT2', $target->kode_singkatan);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'email' => 'taken@example.test']);
    }

    public function test_status_can_be_changed_from_the_user_list_but_not_for_yourself(): void
    {
        $superadmin = $this->user('superadmin');
        $target = $this->user('user', ['status' => 'pending']);

        $index = Livewire::actingAs($superadmin)->test(UsersIndex::class);
        // No redirect, so the toast has to reach the browser in this response.
        $index->call('setStatus', $target->uuid, 'approved')
            ->assertDispatched('toasts', fn (string $name, array $params) => str_contains($params['html'], 'data-category="success"'));
        $this->assertSame('approved', $target->fresh()->status);

        $index->call('setStatus', $target->uuid, 'rejected');
        $this->assertSame('rejected', $target->fresh()->status);

        $index->call('setStatus', $superadmin->uuid, 'rejected');
        $this->assertSame('approved', $superadmin->fresh()->status);
    }

    public function test_superadmin_can_reset_another_users_password_but_not_their_own(): void
    {
        $superadmin = $this->user('superadmin');
        $target = $this->user('user');

        $index = Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->assertSee('Atur ulang kata sandi')
            ->call('resetPassword', $target->uuid);

        $this->assertTrue(Hash::check(User::DEFAULT_PASSWORD, $target->fresh()->password));

        $index->call('resetPassword', $superadmin->uuid);
        $this->assertTrue(Hash::check('secret123', $superadmin->fresh()->password));
    }

    public function test_bulk_role_assignment_updates_selected_users_and_skips_self(): void
    {
        $superadmin = $this->user('superadmin');
        $first = $this->user('user');
        $second = $this->user('user');

        Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->set('selected', [$superadmin->uuid, $first->uuid, $second->uuid])
            ->set('bulkRole', 'admin')
            ->call('bulkAssignRole')
            ->assertSet('selected', [])
            ->assertSet('bulkRole', '');

        $this->assertTrue($first->fresh()->hasRole('admin'));
        $this->assertSame('admin', $first->fresh()->role);
        $this->assertTrue($second->fresh()->hasRole('admin'));
        $this->assertTrue($superadmin->fresh()->hasRole('superadmin'));
    }

    public function test_bulk_role_assignment_rejects_invalid_roles(): void
    {
        $superadmin = $this->user('superadmin');
        $target = $this->user('user');

        Livewire::actingAs($superadmin)->test(UsersIndex::class)
            ->set('selected', [$target->uuid])
            ->set('bulkRole', 'superadmin')
            ->call('bulkAssignRole');

        $this->assertTrue($target->fresh()->hasRole('user'));
    }
}
