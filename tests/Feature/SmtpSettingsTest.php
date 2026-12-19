<?php

namespace Tests\Feature;

use App\Actions\Notifications\SaveSmtpSettings;
use App\Actions\Notifications\SendTestEmail;
use App\Models\SmtpSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Smtp/Settings')
                ->where('smtp.id', 1)
                ->where('smtp.smtp_host', 'smtp.gmail.com')
                ->where('smtp.smtp_port', 587)
                ->where('smtp.smtp_encryption', 'tls')
                ->where('smtp.sender_name', 'Medquest Agreement Alert (LAC)')
                ->where('smtp.sender_email', 'noreply@medquest.co.id')
                ->where('smtpStatus.source', 'relay'));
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

        $this->actingAs($admin)->post('/smtp-settings/save', [
            'smtp_enabled' => '1',
            'smtp_host' => '',
            'smtp_port' => '0',
            'smtp_encryption' => 'bogus',
            'smtp_username' => ' new@example.test ',
            'smtp_password' => '   ',
            'sender_name' => '',
            'sender_email' => '',
        ])->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('medquest_flash.message', 'System SMTP configuration saved successfully.');

        $smtp = SmtpSetting::find(1);
        $this->assertTrue((bool) $smtp->smtp_enabled);
        $this->assertSame('smtp.gmail.com', $smtp->smtp_host);
        $this->assertSame(1, $smtp->smtp_port);
        $this->assertSame('tls', $smtp->smtp_encryption);
        $this->assertSame('new@example.test', $smtp->smtp_username);
        $this->assertSame('existing-secret', $smtp->smtp_password);
        $this->assertSame('Medquest Agreement Alert (LAC)', $smtp->sender_name);
        $this->assertSame('new@example.test', $smtp->sender_email);

        $this->actingAs($admin)->post('/smtp-settings/save', [
            'smtp_enabled' => '0',
            'smtp_host' => 'smtp.custom.test',
            'smtp_port' => '465',
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'mailer@example.test',
            'smtp_password' => ' new secret ',
            'sender_name' => 'Custom Sender',
            'sender_email' => 'sender@example.test',
        ])->assertRedirect(route('smtp.settings'));

        $smtp->refresh();
        $this->assertFalse((bool) $smtp->smtp_enabled);
        $this->assertSame('smtp.custom.test', $smtp->smtp_host);
        $this->assertSame(465, $smtp->smtp_port);
        $this->assertSame('ssl', $smtp->smtp_encryption);
        $this->assertSame('newsecret', $smtp->smtp_password);
        $this->assertSame('Custom Sender', $smtp->sender_name);
        $this->assertSame('sender@example.test', $smtp->sender_email);
    }

    public function test_test_email_success_and_failure_messages(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/smtp-settings/test', ['test_to_email' => 'bad'])
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('medquest_flash.message', 'Please provide a valid test recipient email address.');

        $this->actingAs($admin)->post('/smtp-settings/test', ['test_to_email' => 'recipient@example.test'])
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('medquest_flash.type', 'success')
            ->assertSessionHas('medquest_flash.message', fn ($message) => str_contains($message, 'Test email successfully sent to <strong>recipient@example.test</strong> via <strong>SENT_LARAVEL_MAIL</strong>.'));

        SmtpSetting::create([
            'id' => 1,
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

        $this->actingAs($admin)->post('/smtp-settings/test', ['test_to_email' => 'recipient@example.test'])
            ->assertRedirect(route('smtp.settings'))
            ->assertSessionHas('medquest_flash.type', 'error')
            ->assertSessionHas('medquest_flash.message', fn ($message) => str_starts_with($message, 'Test email failed: '));
    }

    public function test_legacy_user_is_denied_and_admin_is_allowed(): void
    {
        $legacy = $this->user('user');

        $this->actingAs($legacy)->get('/smtp-settings')
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('medquest_flash.message', 'Access denied. System SMTP configuration is restricted to Superadmin.');

        $this->actingAs($legacy)->post('/smtp-settings/save', ['smtp_host' => 'x'])
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('medquest_flash.message', 'Access denied. System SMTP configuration is restricted to Superadmin.');

        $this->actingAs($legacy)->post('/smtp-settings/test', ['test_to_email' => 'a@b.test'])
            ->assertRedirect(route('notifications.index'));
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
