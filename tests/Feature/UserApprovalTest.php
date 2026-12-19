<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\NotificationRecipient;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_account_approvals_are_strict_superadmin_only(): void
    {
        $admin = $this->user('admin');
        $data = $this->payload(['kode_singkatan' => 'NOPE', 'email' => 'nope@example.test']);

        $this->actingAs($admin)->get('/user-approvals')
            ->assertRedirect(route('agreements.index'))
            ->assertSessionHas('medquest_flash.message', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

        $this->actingAs($admin)->post('/user-approvals/create-account', $data)->assertRedirect();
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'NOPE']);

        $this->actingAs($admin)->post('/user-approvals/1/approve')->assertRedirect(route('agreements.index'));
        $this->actingAs($admin)->post('/user-approvals/1/reject')->assertRedirect(route('agreements.index'));
    }

    public function test_superadmin_index_returns_counts_tabs_search_users_and_departments(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $super = $this->user('superadmin', ['kode_singkatan' => 'ITD', 'nama_lengkap' => 'ITD Superadmin']);
        $this->user('user', ['kode_singkatan' => 'PEND', 'status' => 'pending']);
        $this->user('admin', ['kode_singkatan' => 'DIAS', 'nama_lengkap' => 'Diaz Approved', 'status' => 'approved']);
        $this->user('user', ['kode_singkatan' => 'REJ', 'status' => 'rejected']);

        $this->actingAs($super)->get('/user-approvals?tab=approved&q=DIAZ')
            ->assertInertia(fn (Assert $page) => $page
                ->component('UserApprovals/Index')
                ->where('countPending', 1)
                ->where('countApproved', 2)
                ->where('countRejected', 1)
                ->where('countTotal', 4)
                ->where('tab', 'approved')
                ->where('search', 'DIAZ')
                ->has('usersList', 1)
                ->where('usersList.0.kode_singkatan', 'DIAS')
                ->where('allDepartments', fn ($departments) => collect($departments)->pluck('kode_dept')->contains('MHO'))
                ->where('allDepartments.0.kode_dept', 'MHO'));
    }

    public function test_create_account_validates_and_creates_approved_user_with_spatie_role(): void
    {
        $super = $this->user('superadmin');

        $this->actingAs($super)->post('/user-approvals/create-account', [])
            ->assertSessionHas('medquest_flash.message', 'Full Name, Initial Code, Department, and Password are required.');
        $this->actingAs($super)->post('/user-approvals/create-account', $this->payload(['email' => 'bad-email']))
            ->assertSessionHas('medquest_flash.message', 'Invalid Email Address format.');
        $this->actingAs($super)->post('/user-approvals/create-account', $this->payload(['kode_singkatan' => 'X']))
            ->assertSessionHas('medquest_flash.message', 'Initial Code must be between 2 and 10 characters.');
        $this->actingAs($super)->post('/user-approvals/create-account', $this->payload(['password' => '123']))
            ->assertSessionHas('medquest_flash.message', 'Password must be at least 6 characters.');
        $this->actingAs($super)->post('/user-approvals/create-account', $this->payload(['password_confirm' => 'different']))
            ->assertSessionHas('medquest_flash.message', 'Password confirmation does not match.');

        $this->actingAs($super)->post('/user-approvals/create-account', $this->payload())
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));

        $created = User::where('kode_singkatan', 'SCA')->firstOrFail();
        $this->assertSame('admin', $created->role);
        $this->assertSame('approved', $created->status);
        $this->assertSame('MHO', $created->departemen_default);
        $this->assertTrue($created->hasRole('admin'));
        $this->assertTrue(Hash::check('secret123', $created->password));

        $duplicate = $this->payload(['nama_lengkap' => 'Other', 'kode_singkatan' => 'OTH']);
        $this->actingAs($super)->post('/user-approvals/create-account', $duplicate)
            ->assertSessionHas('medquest_flash.message');
        $this->assertDatabaseHas('users', ['kode_singkatan' => 'SCA']);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'OTH', 'email' => $duplicate['email']]);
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

        $this->actingAs($super)->post('/user-approvals/'.$pending->id.'/approve')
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
        $this->assertStringContainsString('APPROVED', (string) session('medquest_flash.message'));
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

        $this->actingAs($super)->post('/user-approvals/'.$pending->id.'/reject')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('rejected', $pending->fresh()->status);

        $this->actingAs($super)->post('/user-approvals/'.$super->id.'/delete')
            ->assertSessionHas('medquest_flash.message', 'You cannot delete your own currently active account.');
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

        $this->actingAs($super)->post('/user-approvals/'.$target->id.'/delete')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertSame($super->id, (int) $agreement->fresh()->created_by_user_id);
        $this->assertSame($super->id, (int) $history->fresh()->user_id);
        $this->assertSame($super->id, (int) $recipient->fresh()->added_by_user_id);
    }

    public function test_set_role_and_update_departments_sync_roles_and_legacy_columns(): void
    {
        $super = $this->user('superadmin');
        $target = $this->user('admin', ['kode_singkatan' => 'TGT', 'departemen_default' => 'MHO']);

        $this->actingAs($super)->post('/user-approvals/'.$target->id.'/role', ['new_role' => 'superadmin'])
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $target->refresh();
        $this->assertSame('superadmin', $target->role);
        $this->assertSame('ALL', $target->departemen_default);
        $this->assertTrue($target->hasRole('superadmin'));
        $this->assertFalse($target->hasRole('admin'));

        $this->actingAs($super)->post('/user-approvals/'.$target->id.'/departments', [
            'departments' => ['mho', 'ga!', 'MHO', 'hc'],
        ])->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $target->refresh();
        $this->assertSame('MHO,GA,HC', $target->allowed_departments);
        $this->assertSame('MHO', $target->departemen_default);
        $this->assertStringContainsString('Department access', (string) session('medquest_flash.message'));

        $this->actingAs($super)->post('/user-approvals/'.$target->id.'/departments', [
            'departments' => [],
        ])->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('NONE', $target->fresh()->allowed_departments);
    }
}
