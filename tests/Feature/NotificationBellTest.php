<?php

namespace Tests\Feature;

use App\Livewire\Notifications\Bell;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Department::create(['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare']);
    }

    private function u(string $role, string $code, array $o = [], bool $assignRole = true): User
    {
        $user = User::create(array_merge([
            'nama_lengkap' => $role.' '.$code,
            'kode_singkatan' => $code,
            'email' => strtolower($code).'@example.test',
            'password' => Hash::make('secret123'),
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $o));
        if ($assignRole) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function makeAgreement(User $creator): Agreement
    {
        return Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => 'MHO',
            'document_number' => 'DOC-'.random_int(1000, 9999),
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => 1,
            'expiry_date_na' => 1,
            'created_by_user_id' => $creator->id,
            'created_by_code' => $creator->kode_singkatan,
            'created_by_log' => $creator->kode_singkatan.', 01 JAN 2026',
        ]);
    }

    private function makeNotification(User $user, Agreement $agreement, string $subject, array $attrs = []): EmailNotification
    {
        return EmailNotification::create(array_merge([
            'agreement_id' => $agreement->id,
            'user_id' => $user->id,
            'recipient_email' => $user->email,
            'recipient_code' => $user->kode_singkatan,
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => $subject,
            'body_html' => '<p>Body</p>',
            'status_kirim' => 'SENT_GMAIL_SMTP',
            'is_read' => false,
        ], $attrs));
    }

    private function lastToast(): array
    {
        $toasts = session()->get('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    public function test_bell_renders_in_app_header_with_unread_badge(): void
    {
        $admin = $this->u('admin', 'ADM');
        $agreement = $this->makeAgreement($admin);
        $this->makeNotification($admin, $agreement, 'First notification');
        $this->makeNotification($admin, $agreement, 'Second notification');

        $this->actingAs($admin)->get('/notifications')
            ->assertOk()
            ->assertSeeLivewire(Bell::class)
            ->assertSee('notification-bell-trigger', false);

        Livewire::actingAs($admin)
            ->test(Bell::class)
            ->assertViewHas('unreadCount', 2)
            ->assertSee('First notification')
            ->assertSee('Mark all as read')
            ->assertSee('Clear notifications')
            ->assertSee(route('notifications.all'));
    }

    public function test_bell_marks_read_and_clears_individual_and_all_notifications(): void
    {
        $admin = $this->u('admin', 'ADM2');
        $agreement = $this->makeAgreement($admin);
        $first = $this->makeNotification($admin, $agreement, 'First');
        $second = $this->makeNotification($admin, $agreement, 'Second');

        Livewire::actingAs($admin)
            ->test(Bell::class)
            ->call('markAsRead', $first->id)
            ->assertViewHas('unreadCount', 1);
        $this->assertTrue($first->fresh()->is_read);
        $this->assertFalse($second->fresh()->is_read);
        $this->assertSame('Notification marked as read.', $this->lastToast()['description'] ?? null);

        Livewire::actingAs($admin)
            ->test(Bell::class)
            ->call('markAllAsRead')
            ->assertViewHas('unreadCount', 0);
        $this->assertTrue($second->fresh()->is_read);
        $this->assertSame('All notifications marked as read.', $this->lastToast()['description'] ?? null);

        Livewire::actingAs($admin)
            ->test(Bell::class)
            ->call('clearLog', $first->id);
        $this->assertModelMissing($first);

        Livewire::actingAs($admin)
            ->test(Bell::class)
            ->call('clearAll');
        $this->assertSame(0, EmailNotification::count());
        $this->assertSame('All notifications cleared.', $this->lastToast()['description'] ?? null);
    }

    public function test_bell_scopes_regular_users_to_their_own_notifications(): void
    {
        $user = $this->u('user', 'USR');
        $admin = $this->u('admin', 'BOS');
        $agreement = $this->makeAgreement($admin);
        $own = $this->makeNotification($admin, $agreement, 'Mine', [
            'user_id' => $admin->id,
            'recipient_code' => 'USR',
        ]);
        $other = $this->makeNotification($admin, $agreement, 'Theirs');

        Livewire::actingAs($user)
            ->test(Bell::class)
            ->assertViewHas('unreadCount', 1)
            ->assertSee('Mine')
            ->assertDontSee('Theirs')
            ->call('markAllAsRead');
        $this->assertTrue($own->fresh()->is_read);
        $this->assertFalse($other->fresh()->is_read);

        $secondOwn = $this->makeNotification($user, $agreement, 'Mine again');
        Livewire::actingAs($user)
            ->test(Bell::class)
            ->call('clearAll');
        $this->assertModelMissing($own);
        $this->assertModelMissing($secondOwn);
        $this->assertModelExists($other);
    }

    public function test_bell_actions_require_view_notifications_permission(): void
    {
        $noAccess = $this->u('user', 'NOVIEW', [], false);
        $admin = $this->u('admin', 'ADMB');
        $agreement = $this->makeAgreement($admin);
        $log = $this->makeNotification($noAccess, $agreement, 'Protected log');

        Livewire::actingAs($noAccess)
            ->test(Bell::class)
            ->assertViewHas('unreadCount', 0)
            ->assertDontSee('Protected log')
            ->call('markAsRead', $log->id)
            ->call('markAllAsRead')
            ->call('clearLog', $log->id)
            ->call('clearAll');

        $this->assertFalse($log->fresh()->is_read);
        $this->assertModelExists($log);
    }

    public function test_notifications_page_actions_mark_read_and_clear_with_scope(): void
    {
        $user = $this->u('user', 'PAGE');
        $admin = $this->u('admin', 'PAGEADM');
        $agreement = $this->makeAgreement($user);
        $own = $this->makeNotification($admin, $agreement, 'Own log', ['recipient_code' => 'PAGE']);
        $other = $this->makeNotification($admin, $agreement, 'Other log');

        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->assertSee('Mark as Read')
            ->assertSee('Clear')
            ->call('markAsRead', $other->id);
        $this->assertSame('You do not have permission to update this email log.', $this->lastToast()['description'] ?? null);
        $this->assertFalse($other->fresh()->is_read);

        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->call('markAsRead', $own->id);
        $this->assertTrue($own->fresh()->is_read);

        $unreadOwn = $this->makeNotification($user, $agreement, 'Own unread');
        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->call('markAllAsRead');
        $this->assertTrue($unreadOwn->fresh()->is_read);
        $this->assertFalse($other->fresh()->is_read);

        Livewire::actingAs($user)
            ->test(NotificationsIndex::class)
            ->call('clearLog', $own->id);
        $this->assertModelMissing($own);

        Livewire::actingAs($admin)
            ->test(NotificationsIndex::class)
            ->call('markAsRead', $other->id)
            ->call('clearLog', $other->id);
        $this->assertModelMissing($other);
    }

    public function test_all_notifications_page_lists_pages_and_clears_scoped_notifications(): void
    {
        $admin = $this->u('admin', 'ADM9');
        $agreement = $this->makeAgreement($admin);
        foreach (range(1, 16) as $i) {
            $last = $this->makeNotification($admin, $agreement, 'Reminder '.$i);
        }

        $this->actingAs($admin)->get(route('notifications.all'))
            ->assertOk()
            ->assertSee('Showing 1 to 15 of 16 results');

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Notifications\All::class)
            ->call('nextPage', 'page')
            ->assertSee('Showing 16 to 16 of 16 results')
            ->call('clearLog', $last->id)
            ->assertDispatched('notifications-updated')
            ->assertSee('Showing 1 to 15 of 15 results')
            ->call('clearAll')
            ->assertSee('You are all caught up.');
    }

    public function test_all_notifications_page_requires_permission(): void
    {
        $user = $this->u('user', 'USR9');
        $user->syncRoles([]);
        $user->syncPermissions([]);
        $user->forceFill(['role' => 'none'])->save();

        $this->actingAs($user)->get(route('notifications.all'))->assertForbidden();
    }

    public function test_clicking_a_notification_opens_its_document_and_marks_it_read(): void
    {
        $admin = $this->u('admin', 'ADMO');
        $agreement = $this->makeAgreement($admin);
        $log = $this->makeNotification($admin, $agreement, 'Open me');

        Livewire::actingAs($admin)->test(Bell::class)
            ->assertSee('wire:click="open('.$log->id.')"', false)
            ->call('open', $log->id)
            ->assertRedirect(route('documents.show', ['document' => $agreement->uuid]));

        $this->assertTrue($log->fresh()->is_read);
    }
}
