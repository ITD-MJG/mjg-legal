<?php

namespace Tests\Feature;

use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Models\Agreement;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function u(string $role, array $o = [], bool $assignRole = true): User
    {
        static $n = 0;
        $n++;
        $u = User::create(array_merge([
            'nama_lengkap' => 'U'.$n,
            'kode_singkatan' => 'K'.$n,
            'email' => 'u'.$n.'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $o));
        if ($assignRole) {
            $u->assignRole($role);
        }

        return $u;
    }

    public function test_page_shows_both_tables_without_recipients_or_smtp_button(): void
    {
        $this->actingAs($this->u('admin'))->get('/notifications')
            ->assertOk()
            ->assertSeeLivewire(NotificationsIndex::class)
            ->assertSee('Deadline Monitoring')
            ->assertSee('Upcoming Deadlines (H-90 to H-0)')
            ->assertSee('Email Logs')
            ->assertDontSee('Notification Recipients')
            ->assertDontSee('>Email SMTP Settings</a>', false);
    }

    public function test_deadline_table_lists_only_documents_expiring_within_90_days_and_pages(): void
    {
        $admin = $this->u('admin');
        $make = fn (string $number, int $days) => Agreement::create([
            'doc_type' => 'COOPERATION', 'status_proses' => 'BERJALAN', 'department' => 'MHO',
            'document_number' => $number, 'customer' => 'Sample', 'product_description' => 'Sample',
            'serial_number' => 'N/A', 'effective_date_na' => 1, 'expiry_date_na' => 0,
            'expiry_date' => today()->addDays($days)->toDateString(),
            'created_by_user_id' => $admin->id, 'created_by_code' => $admin->kode_singkatan, 'created_by_log' => 'x',
        ]);
        $make('PAST', -1);
        $make('FAR', 91);
        foreach (range(1, 16) as $i) {
            $make('DUE-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), $i * 5);
        }

        $numbers = fn ($component) => array_column($component->viewData('upcomingH'), 'document_number');

        $component = Livewire::actingAs($admin)->test(NotificationsIndex::class)
            ->assertSee('Showing 1 to 15 of 16 results')
            ->call('nextPage', 'p');
        $this->assertSame(['DUE-16'], $numbers($component));

        $component->set('q', 'DUE-03');
        $this->assertSame(['DUE-03'], $numbers($component));

        $component->call('resetFilters')->call('sortBy', 'expiry');
        $this->assertSame('DUE-16', $numbers($component)[0]);

        $component->set('dept', 'LAC');
        $this->assertSame([], $numbers($component));
    }

    private function lastToast(): array
    {
        $toasts = session()->get('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    public function test_run_now_clear_logs_and_permission_denials(): void
    {
        $user = $this->u('user', ['departemen_default' => 'MHO', 'allowed_departments' => 'MHO']);

        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->call('runNow')
            ->assertRedirect('/notifications');
        $this->assertSame('Access denied. Only Superadmin can run the reminder scan manually.', $this->lastToast()['description'] ?? null);

        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->call('clearLogs')
            ->assertRedirect('/notifications');
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
        $this->assertSame('Email log history cleared successfully.', $this->lastToast()['description'] ?? null);

        $admin = $this->u('admin');
        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->call('runNow')
            ->assertRedirect('/notifications');
        $this->assertSame('success', $this->lastToast()['category'] ?? null);
        $this->assertStringStartsWith('Deadline reminder scan completed: ', (string) ($this->lastToast()['description'] ?? ''));

        $noAccess = $this->u('user', ['kode_singkatan' => 'NOACC'], false);
        $this->actingAs($noAccess)->get('/notifications')
            ->assertRedirect(route('documents.index'));
        $this->assertSame('error', $this->lastToast()['category'] ?? null);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/notifications')->assertRedirect(route('login'));
    }

    public function test_notification_mutation_routes_are_removed(): void
    {
        foreach ([
            'notifications.recipients',
            'notifications.recipients.toggle',
            'notifications.recipients.delete',
            'notifications.run-now',
            'notifications.clear-logs',
        ] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        $admin = $this->u('admin');
        $this->actingAs($admin)->post('/notifications/recipients', ['email' => 'x@example.test'])->assertNotFound();
        $this->actingAs($admin)->post('/notifications/run-now')->assertNotFound();
        $this->actingAs($admin)->post('/notifications/clear-logs')->assertNotFound();
    }
}
