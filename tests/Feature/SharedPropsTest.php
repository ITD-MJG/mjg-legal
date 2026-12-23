<?php

namespace Tests\Feature;

use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\UserApprovals\Index as UserApprovalsIndex;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role, array $overrides = []): User
    {
        $n = User::count() + 1;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Shared User '.$n,
            'kode_singkatan' => 'SH'.$n,
            'email' => 'shared'.$n.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    public function test_shared_props_and_layout_values_follow_server_permissions_on_all_pages(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $admin = $this->user('admin', ['kode_singkatan' => 'ADM']);
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LEG',
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);

        $mine = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'BERJALAN',
            'no_urut_dokumen' => 731,
            'department' => 'MHO',
            'document_number' => 'S-1',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'expiry_date' => date('Y-m-d', strtotime('+20 days')),
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $legacy->id,
            'created_by_code' => 'LEG',
            'created_by_log' => 'LEG, 15 JAN 2026',
        ]);

        $captured = [];
        View::composer('components.layouts.app', function ($view) use (&$captured): void {
            $captured = $view->getData();
        });

        $this->actingAs($admin)->get('/documents?dept=MHO&proses=BERJALAN')->assertOk();
        $this->assertSame('ADM', $captured['user']['kode_singkatan']);
        $this->assertTrue($captured['permissions']['isSuperadmin']);
        $this->assertFalse($captured['permissions']['isStrictSuperadmin']);
        $this->assertFalse($captured['permissions']['canManageUsers']);
        $this->assertTrue($captured['permissions']['canManageDepartments']);
        $this->assertTrue($captured['permissions']['canManageDocumentTypes']);
        $this->assertSame('MHO', $captured['currDept']);
        $this->assertSame('BERJALAN', $captured['selectedProses']);
        $this->assertSame(1, $captured['userTotalDocs']);
        $this->assertSame(1, $captured['userDeptCounts']['MHO']);
        $this->assertSame('MHO', $captured['sidebarDepts'][0]['kode_dept']);
        $this->assertSame(0, $captured['pendingApprovalsCount']);

        $captured = [];
        $this->actingAs($legacy)->get('/documents?dept=MHO')->assertOk();
        $this->assertFalse($captured['permissions']['isSuperadmin']);
        $this->assertFalse($captured['permissions']['isStrictSuperadmin']);
        $this->assertFalse($captured['permissions']['canUseDraftingReview']);
        $this->assertFalse($captured['permissions']['canManageDocumentTypes']);
        $this->assertSame(['MHO'], $captured['permissions']['allowedDepartments']);
        $this->assertSame('MHO', $captured['currDept']);
        $this->assertSame(1, $captured['userTotalDocs']);

        $captured = [];
        $this->actingAs($legacy)->get('/documents/'.$mine->uuid)
            ->assertOk()
            ->assertSeeLivewire(DocumentDetail::class)
            ->assertSee('id="toaster"', false);
        $this->assertFalse($captured['permissions']['isSuperadmin']);
        $this->assertSame(1, $captured['userTotalDocs']);
        $this->assertSame('LEG', $captured['user']['kode_singkatan']);

        $captured = [];
        $this->actingAs($legacy)->get('/notifications')
            ->assertOk()
            ->assertSeeLivewire(NotificationsIndex::class);
        $this->assertFalse($captured['permissions']['canRunScan']);
        $this->assertSame(1, $captured['userTotalDocs']);
        $this->assertSame('LEG', $captured['user']['kode_singkatan']);
    }

    public function test_app_layout_receives_user_sidebar_and_permission_data(): void
    {
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
        $superadmin = $this->user('superadmin', [
            'kode_singkatan' => 'SUP',
            'nama_lengkap' => 'Layout Superadmin',
        ]);
        $admin = $this->user('admin', [
            'kode_singkatan' => 'ADM',
            'nama_lengkap' => 'Layout Admin',
        ]);

        $captured = [];
        View::composer('components.layouts.app', function ($view) use (&$captured): void {
            $captured = $view->getData();
        });

        $this->actingAs($superadmin);
        $html = view('components.layouts.app', ['slot' => 'Layout probe'])->render();

        $this->assertStringContainsString('Layout Superadmin', $html);
        $this->assertStringContainsString('/assets/img/logo_medquest.png', $html);
        $this->assertStringContainsString('Medquest Legal', $html);
        $this->assertStringContainsString('href="'.route('dashboard.index').'"', $html);
        $this->assertStringContainsString('href="'.route('documents.types.index').'"', $html);
        $this->assertStringContainsString('id="toaster"', $html);
        $this->assertStringContainsString('href="'.route('settings.users.index').'"', $html);
        $this->assertStringContainsString('href="'.route('settings.roles.index').'"', $html);
        $this->assertStringContainsString('href="'.route('settings.permissions.index').'"', $html);
        $this->assertStringContainsString('href="'.route('user.approvals').'"', $html);
        $this->assertStringContainsString('id="user-menu-popover" data-side="bottom" data-align="end" data-popover', $html);
        $this->assertSame('SUP', $captured['user']['kode_singkatan']);
        $this->assertSame('MHO', $captured['sidebarDepts'][0]['kode_dept']);
        $this->assertTrue($captured['permissions']['isSuperadmin']);
        $this->assertTrue($captured['permissions']['canManageUsers']);
        $this->assertTrue($captured['permissions']['canManageDocumentTypes']);
        $this->assertArrayHasKey('pendingDraftingDocNoCount', $captured);
        $this->assertArrayHasKey('allowedDocTypes', $captured);

        $captured = [];
        $this->actingAs($superadmin)->get('/user-approvals')
            ->assertOk()
            ->assertSeeLivewire(UserApprovalsIndex::class)
            ->assertSee('Account Approvals')
            ->assertSee('id="toaster"', false);
        $this->assertSame('SUP', $captured['user']['kode_singkatan']);
        $this->assertSame(0, $captured['pendingApprovalsCount']);

        $captured = [];
        $this->actingAs($admin);
        $html = view('components.layouts.app', ['slot' => 'Layout probe'])->render();

        $this->assertStringContainsString('Layout Admin', $html);
        $this->assertStringNotContainsString('href="'.route('settings.users.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('settings.roles.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('settings.permissions.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('user.approvals').'"', $html);
        $this->assertSame('ADM', $captured['user']['kode_singkatan']);
        $this->assertTrue($captured['permissions']['isSuperadmin']);
        $this->assertFalse($captured['permissions']['isStrictSuperadmin']);
        $this->assertFalse($captured['permissions']['canManageUsers']);
        $this->assertArrayHasKey('canManageDocumentTypes', $captured['permissions']);
        $this->assertTrue($captured['permissions']['canManageDocumentTypes']);
        $this->assertArrayHasKey('pendingDraftingDocNoCount', $captured);

        $legacy = $this->user('user', ['kode_singkatan' => 'LEG']);
        $captured = [];
        $this->actingAs($legacy);
        $html = view('components.layouts.app', ['slot' => 'Layout probe'])->render();

        $this->assertFalse($captured['permissions']['canManageDocumentTypes']);
        $this->assertStringNotContainsString('href="'.route('documents.types.index').'"', $html);
        $this->assertStringNotContainsString('Document Types', $html);
    }
}
