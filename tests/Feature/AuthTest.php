<?php

namespace Tests\Feature;

use App\Actions\Users\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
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

    public function test_login_validation_pending_rejected_and_successful_login(): void
    {
        Livewire::test(Login::class)
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Please enter your Email / User Code and Password.', session('toasts.0.description'));

        $admin = $this->user('admin', [
            'kode_singkatan' => 'adm',
            'email' => null,
            'password' => 'secret123',
            'departemen_default' => 'MHO',
        ]);

        Livewire::test(Login::class)
            ->set('identitas', 'ADM')
            ->set('password', 'wrong')
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Invalid Email / User Code or Password.', session('toasts.0.description'));

        $pending = $this->user('user', ['kode_singkatan' => 'PND', 'email' => null, 'status' => 'pending']);
        Livewire::test(Login::class)
            ->set('identitas', 'PND')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Account Under Review', session('toasts.0.title'));
        $this->assertSame('Your account with code PND has been registered and is currently under review by the Medquest Team. Please wait for Superadmin approval and check back periodically.', session('toasts.0.description'));

        $rejected = $this->user('user', ['kode_singkatan' => 'REJ', 'email' => null, 'status' => 'rejected']);
        Livewire::test(Login::class)
            ->set('identitas', 'REJ')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Account Registration Rejected', session('toasts.0.title'));
        $this->assertSame('Registration for account code REJ was rejected by the Superadmin. Please contact the Medquest administrator.', session('toasts.0.description'));

        Livewire::test(Login::class)
            ->set('identitas', 'adm')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('dashboard.index', ['dept' => 'MHO']));
        $this->assertAuthenticatedAs($admin);
        $this->assertFalse(session()->has('toasts'));

        $this->actingAs($admin)->get('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('You have been signed out.', session('toasts.0.description'));
    }

    public function test_successful_login_does_not_flash_success_notification(): void
    {
        $admin = $this->user('admin', [
            'kode_singkatan' => 'adm',
            'email' => null,
            'password' => 'secret123',
            'departemen_default' => 'MHO',
        ]);

        Livewire::test(Login::class)
            ->set('identitas', 'adm')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('dashboard.index', ['dept' => 'MHO']));

        $this->assertFalse(session()->has('toasts'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_page_renders_brand_panel_logo_and_basecoat_toaster(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('#101098')
            ->assertSee('/assets/img/logo_medquest.png')
            ->assertSee('id="toaster"', false)
            ->assertSee('class="toaster"', false)
            ->assertSee('Sign In')
            ->assertSee('wire:submit="login"', false);
    }

    public function test_register_is_restricted_and_login_page_redirects_authenticated_users(): void
    {
        $admin = $this->user('admin');

        $this->get('/register')->assertRedirect(route('login'));
        $this->assertSame('Account creation is restricted to Superadmin only.', session('toasts.0.description'));

        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/register')->assertRedirect(route('user.approvals'));
        $this->actingAs($admin)->get('/login')->assertRedirect(route('dashboard.index'));

        $this->withSession(['registered_pending' => [
            'nama_lengkap' => 'Pending Person',
            'kode_singkatan' => 'PND',
            'departemen' => 'MHO',
            'email' => 'pending@example.test',
        ]])->get('/register-pending')
            ->assertOk()
            ->assertSee('Account Registration Received')
            ->assertSee('Pending Person')
            ->assertSee('Back to Sign In');
    }

    public function test_change_password_validation_messages_and_success(): void
    {
        $user = $this->user('user', ['password' => 'secret123']);
        $this->actingAs($user);

        $this->post('/change-password', [])->assertRedirect();
        $this->assertSame('Please fill in Current Password, New Password, and Confirm New Password.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'wrong',
            'new_password' => 'newsecret',
            'confirm_password' => 'newsecret',
        ])->assertRedirect();
        $this->assertSame('Current password is incorrect.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => '123',
            'confirm_password' => '123',
        ])->assertRedirect();
        $this->assertSame('New password must be at least 6 characters.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => 'newsecret',
            'confirm_password' => 'different',
        ])->assertRedirect();
        $this->assertSame('New password confirmation does not match.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => 'newsecret',
            'confirm_password' => 'newsecret',
        ])->assertRedirect();
        $this->assertSame('Password updated successfully.', session('toasts.0.description'));
        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_change_password_action_checks_current_password(): void
    {
        $user = $this->user('user', ['password' => 'secret123']);

        try {
            app(ChangePassword::class)->execute($user, 'wrong', 'newsecret');
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('Current password is incorrect.', $e->errors()['current_password'] ?? []);
        }

        app(ChangePassword::class)->execute($user, 'secret123', 'newsecret');
        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_shared_permissions_and_layout_props_for_each_role(): void
    {
        $superadmin = $this->user('superadmin', ['kode_singkatan' => 'SUP']);
        $admin = $this->user('admin', ['kode_singkatan' => 'ADM']);
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LEG',
            'allowed_departments' => 'MHO, GA',
            'departemen_default' => 'MHO',
        ]);

        $this->actingAs($superadmin)->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('permissions.isSuperadmin', true)
            ->where('permissions.isStrictSuperadmin', true)
            ->where('permissions.allowedDocTypes', ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'])
            ->where('permissions.allowedDepartments', ['ALL'])
            ->where('permissions.canImport', true)
            ->where('permissions.canManageUsers', true)
            ->where('permissions.canManageSmtp', true)
            ->where('permissions.canRunScan', true)
            ->where('permissions.canClearAllLogs', true)
            ->where('permissions.canManageDepartments', true)
            ->where('permissions.canManageDocumentTypes', true)
            ->where('permissions.canUseDraftingReview', true)
            ->where('permissions.canFillDocumentNumber', true)
            ->where('auth.user.id', $superadmin->id)
            ->has('layout.pendingApprovalsCount')
        );

        $this->actingAs($admin)->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->where('permissions.isSuperadmin', true)
            ->where('permissions.isStrictSuperadmin', false)
            ->where('permissions.canManageUsers', false)
            ->where('permissions.canManageSmtp', true)
            ->where('permissions.canManageDocumentTypes', false)
            ->where('permissions.canUseDraftingReview', true)
            ->where('permissions.canFillDocumentNumber', true)
            ->where('permissions.allowedDocTypes', ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'])
            ->where('permissions.allowedDepartments', ['ALL'])
        );

        $this->actingAs($legacy)->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->where('permissions.isSuperadmin', false)
            ->where('permissions.isStrictSuperadmin', false)
            ->where('permissions.allowedDocTypes', ['COOPERATION', 'COMPANY', 'PRINCIPAL'])
            ->where('permissions.allowedDepartments', ['MHO', 'GA'])
            ->where('permissions.canImport', true)
            ->where('permissions.canManageUsers', false)
            ->where('permissions.canManageSmtp', false)
            ->where('permissions.canRunScan', false)
            ->where('permissions.canClearAllLogs', false)
            ->where('permissions.canManageDepartments', false)
            ->where('permissions.canManageDocumentTypes', false)
            ->where('permissions.canUseDraftingReview', false)
            ->where('permissions.canFillDocumentNumber', false)
        );
    }
}
