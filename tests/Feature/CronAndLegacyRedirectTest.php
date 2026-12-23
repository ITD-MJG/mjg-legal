<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notifications\DeadlineScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CronAndLegacyRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_endpoints_return_json_shape_without_auth_or_csrf(): void
    {
        $this->mock(DeadlineScanner::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andReturn([
                ['tipe' => 'H-30', 'recipient' => 'a@example.test', 'kode' => 'ALERT', 'status' => 'SENT_LARAVEL_MAIL'],
            ]);
        });

        $response = $this->get('/cron_notify.php');
        $response->assertOk()
            ->assertJsonStructure(['timestamp', 'sent_count', 'details'])
            ->assertJsonPath('sent_count', 1)
            ->assertJsonPath('details.0.tipe', 'H-30');

        $this->mock(DeadlineScanner::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andReturn([]);
        });

        $this->post('/cron-notify')
            ->assertOk()
            ->assertJsonPath('sent_count', 0);
    }

    public function test_artisan_command_uses_scanner_and_prints_exact_lines(): void
    {
        $this->mock(DeadlineScanner::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andReturn([
                ['tipe' => 'H-7', 'recipient' => 'alert@example.test', 'kode' => 'ALERT', 'status' => 'SENT_LARAVEL_MAIL'],
            ]);
        });

        $exit = Artisan::call('medquest:notify-deadlines');
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('=== MEDQUEST EXPIRY NOTIFICATION CHECK (H-90 to H-0) ===', $output);
        $this->assertStringContainsString('Time: ', $output);
        $this->assertStringContainsString('New Emails Sent: 1', $output);
        $this->assertStringContainsString(' - [H-7] -> alert@example.test (ALERT) : SENT_LARAVEL_MAIL', $output);
    }

    public function test_legacy_page_mapping_preserves_query_and_handles_fallback_and_change_password(): void
    {
        $map = [
            'login' => 'login',
            'register' => 'register',
            'register_pending' => 'register.pending',
            'logout' => 'logout',
            'agreements' => 'dashboard.index',
            'create' => 'documents.create',
            'import' => 'import.index',
            'export' => 'export.index',
            'notifications' => 'notifications.index',
            'smtp_settings' => 'smtp.settings',
            'user_approvals' => 'settings.users.index',
        ];

        foreach ($map as $page => $routeName) {
            $this->get('/?page='.$page.'&foo=bar')
                ->assertRedirect(route($routeName, ['foo' => 'bar']));
        }

        $this->get('/?page=edit&id=abc-123&foo=bar')
            ->assertRedirect(route('documents.edit', ['document' => 'abc-123', 'foo' => 'bar']));
        $this->get('/?page=detail&id=abc-123&foo=bar')
            ->assertRedirect(route('documents.show', ['document' => 'abc-123', 'foo' => 'bar']));
        $this->get('/?page=edit&foo=bar')
            ->assertRedirect(route('documents.index', ['foo' => 'bar']));
        $this->get('/?page=detail&foo=bar')
            ->assertRedirect(route('documents.index', ['foo' => 'bar']));

        $this->get('/?page=change_password&foo=bar')
            ->assertRedirect(route('dashboard.index', ['foo' => 'bar', 'change_password' => 1]));

        $this->get('/?foo=bar')->assertRedirect(route('login', ['foo' => 'bar']));
        $this->get('/?page=unknown&foo=bar')->assertRedirect(route('login', ['foo' => 'bar']));

        $user = User::create([
            'nama_lengkap' => 'Legacy User',
            'kode_singkatan' => 'LEG',
            'email' => 'legacy@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => 'user',
            'status' => 'approved',
        ]);

        $this->actingAs($user)->post('/?page=unknown&foo=bar')
            ->assertRedirect(route('dashboard.index', ['foo' => 'bar']));
    }
}
