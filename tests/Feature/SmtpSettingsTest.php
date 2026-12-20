<?php

namespace Tests\Feature;

use App\Actions\Notifications\SaveSmtpSettings;
use App\Actions\Notifications\SendTestEmail;
use App\Livewire\SmtpSettings\Index as SmtpSettingsIndex;
use App\Models\SmtpSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class SmtpSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::create([
            'nama_lengkap' => ucfirst($role).' User',
            'kode_singkatan' => strtoupper($role),
            'email' => $role.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_index_creates_defaults_and_exposes_status_for_privileged_users(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/smtp-settings')
            ->assertOk()
            ->assertSeeLivewire(SmtpSettingsIndex::class)
            ->assertSee('Email SMTP Settings')
            ->assertSee('SMTP Configuration')
            ->assertSee('Send Test Email');

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->assertViewHas('smtp', fn ($smtp) => (int) ($smtp['id'] ?? 0) === 1
                && ($smtp['smtp_host'] ?? null) === 'smtp.gmail.com'
                && (int) ($smtp['smtp_port'] ?? 0) === 587
                && ($smtp['smtp_encryption'] ?? null) === 'tls'
                && ($smtp['sender_name'] ?? null) === 'Medquest Agreement Alert (LAC)'
                && ($smtp['sender_email'] ?? null) === 'noreply@medquest.co.id')
            ->assertViewHas('smtpStatus', fn ($status) => ($status['source'] ?? null) === 'relay');
    }

    public function test_save_normalizes_settings_and_preserves_blank_password(): void
    {
        $admin = $this->user('admin');
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => false,
            'smtp_host' => 'old.example.test',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_username' => 'old@example.test',
            'smtp_password' => 'existing-secret',
            'sender_name' => 'Old Name',
            'sender_email' => 'old@example.test',
        ]);

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('smtp_enabled', '1')
            ->set('smtp_host', '')
            ->set('smtp_port', '0')
            ->set('smtp_encryption', 'bogus')
            ->set('smtp_username', ' new@example.test ')
            ->set('smtp_password', '   ')
            ->set('sender_name', '')
            ->set('sender_email', '')
            ->call('save')
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('toasts.0.description', 'System SMTP configuration saved successfully.');

        $smtp = SmtpSetting::find(1);
        $this->assertTrue((bool) $smtp->smtp_enabled);
        $this->assertSame('smtp.gmail.com', $smtp->smtp_host);
        $this->assertSame(1, $smtp->smtp_port);
        $this->assertSame('tls', $smtp->smtp_encryption);
        $this->assertSame('new@example.test', $smtp->smtp_username);
        $this->assertSame('existing-secret', $smtp->smtp_password);
        $this->assertSame('Medquest Agreement Alert (LAC)', $smtp->sender_name);
        $this->assertSame('new@example.test', $smtp->sender_email);

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('smtp_enabled', '0')
            ->set('smtp_host', 'smtp.custom.test')
            ->set('smtp_port', '465')
            ->set('smtp_encryption', 'ssl')
            ->set('smtp_username', 'mailer@example.test')
            ->set('smtp_password', ' new secret ')
            ->set('sender_name', 'Custom Sender')
            ->set('sender_email', 'sender@example.test')
            ->call('save')
            ->assertRedirect(route('smtp.settings'));

        $smtp->refresh();
        $this->assertFalse((bool) $smtp->smtp_enabled);
        $this->assertSame('smtp.custom.test', $smtp->smtp_host);
        $this->assertSame(465, $smtp->smtp_port);
        $this->assertSame('ssl', $smtp->smtp_encryption);
        $this->assertSame('newsecret', $smtp->smtp_password);
        $this->assertSame('Custom Sender', $smtp->sender_name);
        $this->assertSame('sender@example.test', $smtp->sender_email);
    }

    public function test_save_normalizes_blank_fields_to_defaults(): void
    {
        $admin = $this->user('admin');
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => false,
            'smtp_host' => 'old.example.test',
            'smtp_port' => 465,
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'old@example.test',
            'smtp_password' => 'existing-secret',
            'sender_name' => 'Old Name',
            'sender_email' => 'old@example.test',
        ]);

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('smtp_host', '   ')
            ->set('smtp_port', '')
            ->set('smtp_encryption', '')
            ->set('smtp_username', '   ')
            ->set('smtp_password', '   ')
            ->set('sender_name', '   ')
            ->set('sender_email', '   ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('smtp.settings'));

        $smtp = SmtpSetting::find(1);
        $this->assertSame('smtp.gmail.com', $smtp->smtp_host);
        $this->assertSame(587, $smtp->smtp_port);
        $this->assertSame('tls', $smtp->smtp_encryption);
        $this->assertSame('', $smtp->smtp_username);
        $this->assertSame('existing-secret', $smtp->smtp_password);
        $this->assertSame('Medquest Agreement Alert (LAC)', $smtp->sender_name);
        $this->assertSame('noreply@medquest.co.id', $smtp->sender_email);

        app(SaveSmtpSettings::class)->execute([
            'smtp_enabled' => false,
            'smtp_host' => '',
            'smtp_port' => '',
            'smtp_encryption' => '',
            'smtp_username' => '',
            'smtp_password' => '',
            'sender_name' => '',
            'sender_email' => '',
        ]);

        $smtp->refresh();
        $this->assertSame('smtp.gmail.com', $smtp->smtp_host);
        $this->assertSame(587, $smtp->smtp_port);
        $this->assertSame('Medquest Agreement Alert (LAC)', $smtp->sender_name);
        $this->assertSame('noreply@medquest.co.id', $smtp->sender_email);
    }

    public function test_save_validates_settings_without_persisting(): void
    {
        $admin = $this->user('admin');
        SmtpSetting::create([
            'id' => 1,
            'smtp_enabled' => false,
            'smtp_host' => 'old.example.test',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_username' => 'old@example.test',
            'smtp_password' => 'existing-secret',
            'sender_name' => 'Old Name',
            'sender_email' => 'old@example.test',
        ]);

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('smtp_host', str_repeat('a', 151))
            ->set('smtp_port', 'not-a-port')
            ->call('save')
            ->assertHasErrors(['smtp_host', 'smtp_port'])
            ->assertNoRedirect();

        $smtp = SmtpSetting::find(1);
        $this->assertSame('old.example.test', $smtp->smtp_host);
        $this->assertSame(587, $smtp->smtp_port);
    }

    public function test_test_email_success_and_failure_messages(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('test_to_email', 'bad')
            ->call('test')
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('toasts.0.category', 'error')
            ->assertSessionHas('toasts.0.description', 'Please provide a valid test recipient email address.');

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('test_to_email', 'recipient@example.test')
            ->call('test')
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('toasts.0.category', 'success')
            ->assertSessionHas('toasts.0.description', fn ($message) => str_contains((string) $message, 'Test email successfully sent to recipient@example.test via SENT_LARAVEL_MAIL.'));

        SmtpSetting::updateOrCreate(['id' => 1], [
            'smtp_enabled' => true,
            'smtp_host' => '127.0.0.1',
            'smtp_port' => 1,
            'smtp_encryption' => 'tls',
            'smtp_username' => 'mailer@example.test',
            'smtp_password' => 'secret',
            'sender_name' => 'Sender',
            'sender_email' => 'sender@example.test',
        ]);
        config(['mail.default' => 'smtp']);

        Livewire::actingAs($admin)
            ->test(SmtpSettingsIndex::class)
            ->set('test_to_email', 'recipient@example.test')
            ->call('test')
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('toasts.0.category', 'error')
            ->assertSessionHas('toasts.0.description', fn ($message) => str_starts_with((string) $message, 'Test email failed: '));
    }

    public function test_legacy_user_is_denied_and_admin_is_allowed(): void
    {
        $legacy = $this->user('user');
        $admin = $this->user('admin');

        $this->actingAs($legacy)->get('/smtp-settings')
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('toasts.0.description', 'Access denied. System SMTP configuration is restricted to Superadmin.');

        $component = Livewire::actingAs($admin)->test(SmtpSettingsIndex::class);
        Livewire::actingAs($legacy);
        $component->call('save')
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('toasts.0.description', fn ($message) => str_contains((string) $message, 'restricted to Superadmin'));

        $component->call('test')
            ->assertRedirect(route('notifications.index'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/smtp-settings')->assertRedirect(route('login'));
    }

    public function test_smtp_mutation_routes_are_removed(): void
    {
        foreach (['smtp.save', 'smtp.test'] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/smtp-settings/save', ['smtp_host' => 'x'])->assertNotFound();
        $this->actingAs($admin)->post('/smtp-settings/test', ['test_to_email' => 'a@b.test'])->assertNotFound();
    }

    public function test_save_and_send_actions_return_smtp_model_and_result_shape(): void
    {
        $smtp = app(SaveSmtpSettings::class)->execute([
            'smtp_enabled' => true,
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => 2525,
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'u@example.test',
            'smtp_password' => ' p a s s ',
            'sender_name' => 'Name',
            'sender_email' => 'from@example.test',
        ]);
        $this->assertSame(1, $smtp->id);
        $this->assertSame('pass', $smtp->smtp_password);
        $this->assertSame(2525, $smtp->smtp_port);
        $invalid = app(SendTestEmail::class)->execute('not-an-email');
        $this->assertSame(['ok' => false, 'channel' => null, 'error' => 'Invalid recipient email address.'], $invalid);
        $ok = app(SendTestEmail::class)->execute('recipient@example.test');
        $this->assertTrue($ok['ok']);
        $this->assertSame('SENT_LARAVEL_MAIL', $ok['channel']);
        $this->assertNull($ok['error']);
    }
}
