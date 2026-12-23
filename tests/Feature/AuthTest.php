<?php

namespace Tests\Feature;

use App\Actions\Users\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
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

    public function test_remember_me_sets_the_remember_cookie(): void
    {
        $user = $this->user('user', ['password' => 'secret123']);
        $cookie = Auth::guard()->getRecallerName();

        Livewire::test(Login::class)
            ->set('identitas', $user->email)
            ->set('password', 'secret123')
            ->call('login');
        $this->assertFalse(Cookie::hasQueued($cookie));

        Auth::logout();
        Cookie::flushQueuedCookies();

        Livewire::test(Login::class)
            ->set('identitas', $user->email)
            ->set('password', 'secret123')
            ->set('remember', true)
            ->call('login');
        $this->assertTrue(Cookie::hasQueued($cookie));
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
            ->assertSee('#101399')
            ->assertSee('/assets/img/logo_medquest.png')
            ->assertSee('id="toaster"', false)
            ->assertSee('class="toaster"', false)
            ->assertSee('Sign In')
            ->assertSee('wire:submit="login"', false);
    }

    public function test_login_form_is_inside_livewire_component_root(): void
    {
        $response = $this->get('/login')->assertOk();

        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);

        $this->assertSame(1, $xpath->query('//*[@*[name()="wire:id"]]//form[@*[name()="wire:submit"]]')->length);
    }

    public function test_register_is_restricted_and_login_page_redirects_authenticated_users(): void
    {
        $admin = $this->user('admin');

        $this->get('/register')->assertRedirect(route('login'));
        $this->assertSame('Account creation is restricted to Superadmin only.', session('toasts.0.description'));

        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/register')->assertRedirect(route('settings.users.index'));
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

    public function test_authenticated_application_routes_use_auth_middleware_and_redirect_guests(): void
    {
        $urls = [
            '/companies',
            '/companies/create',
            '/departments',
            '/departments/create',
            '/import',
            '/export',
            '/notifications',
            '/smtp-settings',
            '/settings/users',
            '/settings/users/create',
            '/settings/roles',
            '/settings/roles/create',
            '/settings/permissions',
            '/settings/permissions/create',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $protectedNames = [
            'dashboard.index',
            'documents.index',
            'documents.create',
            'documents.types.index',
            'documents.types.create',
            'documents.types.edit',
            'documents.edit',
            'documents.show',
            'companies.index',
            'companies.create',
            'companies.edit',
            'companies.show',
            'departments.index',
            'departments.create',
            'departments.edit',
            'import.index',
            'export.index',
            'notifications.index',
            'smtp.settings',
            'settings.users.index',
            'settings.users.create',
            'settings.users.show',
            'settings.users.edit',
            'settings.roles.index',
            'settings.roles.create',
            'settings.roles.show',
            'settings.roles.edit',
            'settings.permissions.index',
            'settings.permissions.create',
            'settings.permissions.show',
            'settings.permissions.edit',
        ];

        $routesByName = app('router')->getRoutes()->getRoutesByName();

        foreach ($protectedNames as $name) {
            $this->assertArrayHasKey($name, $routesByName, "Route {$name} is missing.");
            $this->assertContains('auth', $routesByName[$name]->gatherMiddleware(), "Route {$name} is missing auth middleware.");
        }
    }

    public function test_shared_permissions_and_layout_props_for_each_role(): void
    {
        $superadmin = $this->user('superadmin', ['kode_singkatan' => 'SUP']);
        $admin = $this->user('admin', ['kode_singkatan' => 'ADM']);
        $legacy = $this->user('user', [
            'kode_singkatan' => 'LEG',
            'departemen_default' => 'MHO',
        ]);

        $captured = [];
        View::composer('components.layouts.app', function ($view) use (&$captured): void {
            $captured = $view->getData();
        });

        $this->actingAs($superadmin)->get('/documents')->assertOk();
        $permissions = $captured['permissions'];
        $this->assertTrue($permissions['isSuperadmin']);
        $this->assertTrue($permissions['isStrictSuperadmin']);
        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], $permissions['allowedDocTypes']);
        $this->assertTrue($permissions['canImport']);
        $this->assertTrue($permissions['canManageUsers']);
        $this->assertTrue($permissions['canManageSmtp']);
        $this->assertTrue($permissions['canRunScan']);
        $this->assertTrue($permissions['canClearAllLogs']);
        $this->assertTrue($permissions['canManageDepartments']);
        $this->assertTrue($permissions['canManageDocumentTypes']);
        $this->assertTrue($permissions['canUseDraftingReview']);
        $this->assertTrue($permissions['canFillDocumentNumber']);
        $this->assertSame($superadmin->id, $captured['user']['id']);

        $captured = [];
        $this->actingAs($admin)->get('/documents')->assertOk();
        $permissions = $captured['permissions'];
        $this->assertTrue($permissions['isSuperadmin']);
        $this->assertFalse($permissions['isStrictSuperadmin']);
        $this->assertFalse($permissions['canManageUsers']);
        $this->assertTrue($permissions['canManageSmtp']);
        $this->assertTrue($permissions['canManageDocumentTypes']);
        $this->assertTrue($permissions['canUseDraftingReview']);
        $this->assertTrue($permissions['canFillDocumentNumber']);
        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], $permissions['allowedDocTypes']);

        $captured = [];
        $this->actingAs($legacy)->get('/documents')->assertOk();
        $permissions = $captured['permissions'];
        $this->assertFalse($permissions['isSuperadmin']);
        $this->assertFalse($permissions['isStrictSuperadmin']);
        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL'], $permissions['allowedDocTypes']);
        $this->assertTrue($permissions['canImport']);
        $this->assertFalse($permissions['canManageUsers']);
        $this->assertFalse($permissions['canManageSmtp']);
        $this->assertFalse($permissions['canRunScan']);
        $this->assertFalse($permissions['canClearAllLogs']);
        $this->assertFalse($permissions['canManageDepartments']);
        $this->assertFalse($permissions['canManageDocumentTypes']);
        $this->assertFalse($permissions['canUseDraftingReview']);
        $this->assertFalse($permissions['canFillDocumentNumber']);
    }
}
