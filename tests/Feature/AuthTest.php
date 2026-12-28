<?php

namespace Tests\Feature;

use App\Actions\Users\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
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
        $this->assertSame('Masukkan email / kode pengguna dan kata sandi Anda.', session('toasts.0.description'));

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
        $this->assertSame('Email / kode pengguna atau kata sandi salah.', session('toasts.0.description'));

        $pending = $this->user('user', ['kode_singkatan' => 'PND', 'email' => null, 'status' => 'pending']);
        Livewire::test(Login::class)
            ->set('identitas', 'PND')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Akun sedang ditinjau', session('toasts.0.title'));
        $this->assertSame('Akun Anda dengan kode PND sudah terdaftar dan sedang ditinjau oleh tim Medquest. Tunggu persetujuan Superadmin dan periksa kembali secara berkala.', session('toasts.0.description'));

        $rejected = $this->user('user', ['kode_singkatan' => 'REJ', 'email' => null, 'status' => 'rejected']);
        Livewire::test(Login::class)
            ->set('identitas', 'REJ')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('login'));
        $this->assertSame('Pendaftaran akun ditolak', session('toasts.0.title'));
        $this->assertSame('Pendaftaran akun dengan kode REJ ditolak oleh Superadmin. Hubungi administrator Medquest.', session('toasts.0.description'));

        Livewire::test(Login::class)
            ->set('identitas', 'adm')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('dashboard.index', ['dept' => 'MHO']));
        $this->assertAuthenticatedAs($admin);
        $this->assertFalse(session()->has('toasts'));

        $this->actingAs($admin)->get('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('Anda sudah keluar.', session('toasts.0.description'));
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
            ->assertSee('Masuk')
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
        $this->assertSame('Pembuatan akun hanya dapat dilakukan oleh Superadmin.', session('toasts.0.description'));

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
            ->assertSee('Pendaftaran akun diterima')
            ->assertSee('Pending Person')
            ->assertSee('Kembali ke halaman masuk');
    }

    public function test_change_password_validation_messages_and_success(): void
    {
        $user = $this->user('user', ['password' => 'secret123']);
        $this->actingAs($user);

        $this->post('/change-password', [])->assertRedirect();
        $this->assertSame('Isi kata sandi saat ini, kata sandi baru, dan konfirmasi kata sandi baru.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'wrong',
            'new_password' => 'newsecret',
            'confirm_password' => 'newsecret',
        ])->assertRedirect();
        $this->assertSame('Kata sandi saat ini salah.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => '123',
            'confirm_password' => '123',
        ])->assertRedirect();
        $this->assertSame('Kata sandi baru minimal 6 karakter.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => 'newsecret',
            'confirm_password' => 'different',
        ])->assertRedirect();
        $this->assertSame('Konfirmasi kata sandi baru tidak cocok.', session('toasts.0.description'));

        $this->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => 'newsecret',
            'confirm_password' => 'newsecret',
        ])->assertRedirect();
        $this->assertSame('Kata sandi berhasil diperbarui.', session('toasts.0.description'));
        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_profile_update_changes_only_the_own_name_and_email(): void
    {
        $this->user('user', ['email' => 'taken@example.test']);
        $user = $this->user('user', ['nama_lengkap' => 'Lama', 'email' => 'own@example.test']);

        $this->post('/profile', ['nama_lengkap' => 'Baru'])->assertRedirect(route('login'));
        $this->assertSame('Lama', $user->fresh()->nama_lengkap);

        $this->actingAs($user);

        $this->post('/profile', ['nama_lengkap' => 'Baru', 'email' => 'TAKEN@example.test'])->assertRedirect();
        $this->assertSame('Email sudah digunakan pengguna lain.', session('toasts.0.description'));
        $this->assertSame('Lama', $user->fresh()->nama_lengkap);

        $this->post('/profile', [
            'nama_lengkap' => 'Baru',
            'email' => 'OWN@example.test',
            'role' => 'superadmin',
            'kode_singkatan' => 'ITD',
        ])->assertRedirect();
        $fresh = $user->fresh();
        $this->assertSame(['Baru', 'own@example.test', 'user', $user->kode_singkatan], [$fresh->nama_lengkap, $fresh->email, $fresh->role, $fresh->kode_singkatan]);

        $this->post('/profile', ['nama_lengkap' => 'Baru', 'email' => ''])->assertRedirect();
        $this->assertNull($user->fresh()->email);
    }

    public function test_change_password_action_checks_current_password(): void
    {
        $user = $this->user('user', ['password' => 'secret123']);

        try {
            app(ChangePassword::class)->execute($user, 'wrong', 'newsecret');
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertContains('Kata sandi saat ini salah.', $e->errors()['current_password'] ?? []);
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
            '/settings/users',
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
            'settings.users.index',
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
        $this->assertFalse($permissions['canRunScan']);
        $this->assertFalse($permissions['canClearAllLogs']);
        $this->assertFalse($permissions['canManageDepartments']);
        $this->assertFalse($permissions['canManageDocumentTypes']);
        $this->assertFalse($permissions['canUseDraftingReview']);
        $this->assertFalse($permissions['canFillDocumentNumber']);
    }
}
