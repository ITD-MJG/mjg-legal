<?php

namespace Tests\Feature;

use App\Actions\Notifications\AddRecipient;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Models\NotificationRecipient;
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

    private function userWithOnlyPermissions(array $permissions): User
    {
        $user = $this->u('user');
        $user->removeRole('user');
        $user->syncPermissions($permissions);

        return $user;
    }

    public function test_page_renders_livewire_and_recipient_flow(): void
    {
        $admin = $this->u('admin');
        NotificationRecipient::create(['email' => 'old@example.test', 'label' => 'Old', 'department' => 'ALL', 'is_active' => true]);

        $this->actingAs($admin)->get('/notifications')
            ->assertOk()
            ->assertSeeLivewire(NotificationsIndex::class)
            ->assertSee('Deadline Monitoring')
            ->assertSee('Upcoming Deadlines (H-90 to H-0)')
            ->assertSee('Notification Recipients')
            ->assertSee('Email Logs');

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->assertViewHas('upcomingH')
            ->assertViewHas('emailLogs')
            ->assertViewHas('recipients', fn ($recipients) => count($recipients) === 1)
            ->assertViewHas('recipientDepts')
            ->assertViewHas('smtpStatus');

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->set('email', 'new@example.test')
            ->set('label', 'New')
            ->set('department', 'MHO')
            ->call('addRecipient')
            ->assertRedirect('/notifications')
            ->assertSessionHas('toasts.0.category', 'success');

        $r = NotificationRecipient::where('email', 'new@example.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->call('toggleRecipient', $r->uuid)
            ->assertRedirect('/notifications');
        $this->assertFalse($r->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->call('deleteRecipient', $r->uuid)
            ->assertRedirect('/notifications');
        $this->assertModelMissing($r);
    }

    public function test_add_recipient_validation_error_flashes_toast_and_redirects(): void
    {
        $admin = $this->u('admin');

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->set('email', 'not-an-email')
            ->call('addRecipient')
            ->assertRedirect('/notifications')
            ->assertSessionHas('toasts.0.category', 'error')
            ->assertSessionHas('toasts.0.description', 'Please enter a valid email address.');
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

        $viewer = $this->userWithOnlyPermissions(['view-notifications']);
        Livewire::actingAs($viewer)
            ->test(NotificationsIndex::class)
            ->set('email', 'denied@example.test')
            ->call('addRecipient')
            ->assertRedirect('/notifications');
        $this->assertSame('error', $this->lastToast()['category'] ?? null);
        $this->assertDatabaseMissing('notification_recipients', ['email' => 'denied@example.test']);

        $recipient = NotificationRecipient::create([
            'email' => 'someone.else@example.test',
            'label' => 'Other',
            'department' => 'ALL',
            'is_active' => true,
            'added_by_user_id' => $admin->id,
        ]);

        Livewire::actingAs($viewer)
            ->test(NotificationsIndex::class)
            ->call('toggleRecipient', $recipient->uuid)
            ->assertRedirect('/notifications');
        $this->assertSame('You do not have permission to update this recipient.', $this->lastToast()['description'] ?? null);
        $this->assertTrue($recipient->fresh()->is_active);

        Livewire::actingAs($viewer)
            ->test(NotificationsIndex::class)
            ->call('deleteRecipient', $recipient->uuid)
            ->assertRedirect('/notifications');
        $this->assertSame('You do not have permission to delete this recipient.', $this->lastToast()['description'] ?? null);
        $this->assertDatabaseHas('notification_recipients', ['id' => $recipient->id]);

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->call('toggleRecipient', 'missing-recipient-id')
            ->assertRedirect('/notifications');
        $this->assertSame('Recipient record not found.', $this->lastToast()['description'] ?? null);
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

    public function test_add_recipient_action_normalizes_email_and_enforces_scope(): void
    {
        $user = $this->u('user', ['departemen_default' => 'MHO', 'allowed_departments' => 'MHO']);
        $res = app(AddRecipient::class)->execute(['email' => ' NEW@Example.Test ', 'label' => 'X', 'department' => 'GA'], $user);
        $this->assertSame('new@example.test', $res['recipient']->email);
        $this->assertSame('MHO', $res['recipient']->department);
    }
}
