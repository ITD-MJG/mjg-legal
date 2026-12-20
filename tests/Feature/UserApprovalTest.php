<?php

namespace Tests\Feature;

use App\Livewire\UserApprovals\Index as UserApprovalsIndex;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\NotificationRecipient;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'user', array $overrides = []): User
    {
        static $n = 0;
        $n++;

        $user = User::create(array_merge([
            'nama_lengkap' => 'User '.$n,
            'kode_singkatan' => 'U'.$n,
            'email' => 'user'.$n.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => null,
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama_lengkap' => 'New Person',
            'kode_singkatan' => 'SCA',
            'email' => 'newperson@example.test',
            'departemen' => 'MHO',
            'role' => 'admin',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
        ], $overrides);
    }

    private function lastToast(): array
    {
        $toasts = session()->get('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    private function createAccountAs(User $actor, array $input)
    {
        $component = Livewire::actingAs($actor)->test(UserApprovalsIndex::class);

        foreach (['nama_lengkap', 'kode_singkatan', 'email', 'departemen', 'role', 'password', 'password_confirm'] as $field) {
            $component->set($field, $input[$field] ?? '');
        }

        return $component->call('createAccount');
    }

    public function test_account_approvals_are_strict_superadmin_only(): void
    {
        $super = $this->user('superadmin', ['kode_singkatan' => 'SUPX']);
        $admin = $this->user('admin');
        $pending = $this->user('user', ['kode_singkatan' => 'PEND', 'status' => 'pending']);
        $other = $this->user('user', ['kode_singkatan' => 'OTHR', 'status' => 'approved']);
        $data = $this->payload(['kode_singkatan' => 'NOPE', 'email' => 'nope@example.test']);

        $this->get('/user-approvals')->assertRedirect(route('login'));

        $this->actingAs($admin)->get('/user-approvals')
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('toasts.0.description', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        foreach ($data as $field => $value) {
            $component->set($field, $value);
        }
        $component->call('createAccount')
            ->assertRedirect(route('user.approvals'));
        $this->assertStringContainsString('Only Superadmin can create new accounts', (string) ($this->lastToast()['description'] ?? ''));
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'NOPE']);

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        $component->call('approve', $pending->id)
            ->assertRedirect(route('documents.index'));
        $this->assertSame('pending', $pending->fresh()->status);

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        $component->call('reject', $pending->id)
            ->assertRedirect(route('documents.index'));
        $this->assertSame('pending', $pending->fresh()->status);

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        $component->call('delete', $other->id)
            ->assertRedirect(route('documents.index'));
        $this->assertDatabaseHas('users', ['id' => $other->id]);

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        $component->call('setRole', $other->id, 'superadmin')
            ->assertRedirect(route('documents.index'));
        $this->assertSame('user', $other->fresh()->role);

        $this->actingAs($super);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($admin);
        $component->call('updateDepartments', $other->id, ['MHO'])
            ->assertRedirect(route('documents.index'));
        $this->assertNull($other->fresh()->allowed_departments);
    }

    public function test_superadmin_index_returns_counts_tabs_search_users_and_departments(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $super = $this->user('superadmin', ['kode_singkatan' => 'ITD', 'nama_lengkap' => 'ITD Superadmin']);
        $this->user('user', ['kode_singkatan' => 'PEND', 'status' => 'pending']);
        $this->user('admin', ['kode_singkatan' => 'DIAS', 'nama_lengkap' => 'Diaz Approved', 'status' => 'approved']);
        $this->user('user', ['kode_singkatan' => 'REJ', 'status' => 'rejected']);

        $this->actingAs($super)->get('/user-approvals?tab=approved&q=DIAZ')
            ->assertOk()
            ->assertSeeLivewire(UserApprovalsIndex::class)
            ->assertSee('Account Approvals')
            ->assertSee('Diaz Approved')
            ->assertSee('id="toaster"', false);

        Livewire::actingAs($super)
            ->withQueryParams(['tab' => 'approved', 'q' => 'DIAZ'])
            ->test(UserApprovalsIndex::class)
            ->assertSet('tab', 'approved')
            ->assertSet('q', 'DIAZ')
            ->assertViewHas('countPending', 1)
            ->assertViewHas('countApproved', 2)
            ->assertViewHas('countRejected', 1)
            ->assertViewHas('countTotal', 4)
            ->assertViewHas('tab', 'approved')
            ->assertViewHas('search', 'DIAZ')
            ->assertViewHas('usersList', fn ($users) => count($users) === 1 && $users[0]['kode_singkatan'] === 'DIAS')
            ->assertViewHas('allDepartments', fn ($departments) => collect($departments)->pluck('kode_dept')->contains('MHO')
                && $departments[0]['kode_dept'] === 'MHO');
    }

    public function test_create_account_validates_and_creates_approved_user_with_spatie_role(): void
    {
        $super = $this->user('superadmin');

        $this->createAccountAs($super, $this->payload([
            'nama_lengkap' => '',
            'kode_singkatan' => '',
            'departemen' => '',
            'password' => '',
            'password_confirm' => '',
        ]))->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Full Name, Initial Code, Department, and Password are required.', $this->lastToast()['description'] ?? null);

        $this->createAccountAs($super, $this->payload(['email' => 'bad-email']))
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Invalid Email Address format.', $this->lastToast()['description'] ?? null);

        $this->createAccountAs($super, $this->payload(['kode_singkatan' => 'X']))
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Initial Code must be between 2 and 10 characters.', $this->lastToast()['description'] ?? null);

        $this->createAccountAs($super, $this->payload(['password' => '123']))
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Password must be at least 6 characters.', $this->lastToast()['description'] ?? null);

        $this->createAccountAs($super, $this->payload(['password_confirm' => 'different']))
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Password confirmation does not match.', $this->lastToast()['description'] ?? null);

        $this->createAccountAs($super, $this->payload())
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
        $this->assertSame('Account New Person (SCA) created and approved.', $this->lastToast()['description'] ?? null);

        $created = User::where('kode_singkatan', 'SCA')->firstOrFail();
        $this->assertSame('admin', $created->role);
        $this->assertSame('approved', $created->status);
        $this->assertSame('MHO', $created->departemen_default);
        $this->assertTrue($created->hasRole('admin'));
        $this->assertTrue(Hash::check('secret123', $created->password));

        $duplicate = $this->payload(['nama_lengkap' => 'Other', 'kode_singkatan' => 'OTH']);
        $this->createAccountAs($super, $duplicate)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Email address newperson@example.test is already registered.', $this->lastToast()['description'] ?? null);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'OTH']);

        $this->createAccountAs($super, $this->payload(['email' => 'other@example.test']))
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('Initial code SCA is already in use.', $this->lastToast()['description'] ?? null);
    }

    public function test_approve_creates_recipient_sends_notification_and_sets_status(): void
    {
        $super = $this->user('superadmin');
        $pending = $this->user('user', [
            'kode_singkatan' => 'PND',
            'nama_lengkap' => 'Pending Person',
            'email' => 'pending@example.test',
            'departemen_default' => 'MHO',
            'status' => 'pending',
        ]);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('approve', $pending->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));

        $pending->refresh();
        $this->assertSame('approved', $pending->status);
        $this->assertDatabaseHas('notification_recipients', [
            'email' => 'pending@example.test',
            'department' => 'MHO',
            'label' => 'Pending Person (PND)',
            'is_active' => 1,
            'added_by_user_id' => $super->id,
        ]);
        $this->assertStringContainsString('APPROVED', (string) session('toasts.0.description'));
    }

    public function test_reject_self_delete_guard_and_delete_reassigns_records(): void
    {
        $super = $this->user('superadmin');
        $target = $this->user('admin', [
            'kode_singkatan' => 'TGT',
            'nama_lengkap' => 'Target User',
            'email' => 'target@example.test',
        ]);
        $pending = $this->user('user', ['status' => 'pending', 'kode_singkatan' => 'REJ2']);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('reject', $pending->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']))
            ->assertSessionHas('toasts.0.category', 'error');
        $this->assertSame('rejected', $pending->fresh()->status);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('delete', $super->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('You cannot delete your own currently active account.', $this->lastToast()['description'] ?? null);
        $this->assertDatabaseHas('users', ['id' => $super->id]);

        $agreement = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => 'MHO',
            'document_number' => 'N/A',
            'customer' => 'Cust',
            'product_description' => 'Prod',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'created_by_user_id' => $target->id,
            'created_by_code' => 'TGT',
            'created_by_log' => 'TGT, 01 JAN 2026',
        ]);
        $history = AgreementHistory::create([
            'agreement_id' => $agreement->id,
            'user_id' => $target->id,
            'kode_singkatan' => 'TGT',
            'tanggal_input' => '2026-01-01',
            'aksi' => 'CREATE',
        ]);
        $recipient = NotificationRecipient::create([
            'email' => 'target@example.test',
            'department' => 'MHO',
            'label' => 'Target',
            'is_active' => true,
            'added_by_user_id' => $target->id,
        ]);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('delete', $target->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('success', $this->lastToast()['category'] ?? null);

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertSame($super->id, (int) $agreement->fresh()->created_by_user_id);
        $this->assertSame($super->id, (int) $history->fresh()->user_id);
        $this->assertSame($super->id, (int) $recipient->fresh()->added_by_user_id);
    }

    public function test_set_role_and_update_departments_sync_roles_and_legacy_columns(): void
    {
        $super = $this->user('superadmin');
        $target = $this->user('admin', ['kode_singkatan' => 'TGT', 'departemen_default' => 'MHO']);

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('setRole', $target->id, 'superadmin')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $target->refresh();
        $this->assertSame('superadmin', $target->role);
        $this->assertSame('ALL', $target->departemen_default);
        $this->assertTrue($target->hasRole('superadmin'));
        $this->assertFalse($target->hasRole('admin'));

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('updateDepartments', $target->id, ['mho', 'ga!', 'MHO', 'hc'])
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $target->refresh();
        $this->assertSame('MHO,GA,HC', $target->allowed_departments);
        $this->assertSame('MHO', $target->departemen_default);
        $this->assertStringContainsString('Department access', (string) ($this->lastToast()['description'] ?? ''));

        Livewire::actingAs($super)
            ->test(UserApprovalsIndex::class)
            ->call('updateDepartments', $target->id, [])
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('NONE', $target->fresh()->allowed_departments);
    }

    public function test_department_modal_preselects_user_departments_and_saves_selection(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        Department::create(['kode_dept' => 'GA', 'nama_dept' => 'General Affairs']);
        $super = $this->user('superadmin');
        $target = $this->user('user', [
            'kode_singkatan' => 'TGT',
            'departemen_default' => 'MHO',
            'allowed_departments' => null,
        ]);

        $component = Livewire::actingAs($super)->test(UserApprovalsIndex::class);

        $component->call('openDepartments', $target->id)
            ->assertSet('deptModalUserId', $target->id)
            ->assertSet('deptSelection', ['MHO'])
            ->assertSee('Departments — TGT');

        $component->call('closeDepartments')
            ->assertSet('deptModalUserId', null)
            ->assertSet('deptSelection', []);

        $component->call('openDepartments', $target->id)
            ->set('deptSelection', ['GA', 'MHO'])
            ->call('updateDepartments')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));

        $this->assertSame('GA,MHO', $target->fresh()->allowed_departments);

        $component = Livewire::actingAs($super)->test(UserApprovalsIndex::class);
        $component->call('openDepartments', $target->id)
            ->assertSet('deptSelection', ['GA', 'MHO']);
    }
}
