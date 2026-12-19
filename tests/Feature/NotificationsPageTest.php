<?php

namespace Tests\Feature;

use App\Actions\Notifications\AddRecipient;
use App\Models\NotificationRecipient;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function u(string $role, array $o = []): User
    {
        static $n = 0;
        $n++;
        $u = User::create(array_merge(['nama_lengkap' => 'U'.$n, 'kode_singkatan' => 'K'.$n, 'email' => 'u'.$n.'@example.test', 'password' => 'secret123', 'departemen_default' => 'ALL', 'role' => $role, 'status' => 'approved'], $o));
        $u->assignRole($role);

        return $u;
    }

    public function test_page_props_and_recipient_flow(): void
    {
        $admin = $this->u('admin');
        NotificationRecipient::create(['email' => 'old@example.test', 'label' => 'Old', 'department' => 'ALL', 'is_active' => true]);
        $this->actingAs($admin)->get('/notifications')->assertInertia(fn (Assert $p) => $p->component('Notifications/Index')->has('upcomingH')->has('emailLogs')->has('recipients', 1)->has('recipientDepts')->has('smtpStatus'));
        $this->actingAs($admin)->post('/notifications/recipients', ['email' => 'new@example.test', 'label' => 'New', 'department' => 'MHO'])->assertRedirect('/notifications')->assertSessionHas('medquest_flash.type', 'success');
        $r = NotificationRecipient::where('email', 'new@example.test')->firstOrFail();
        $this->actingAs($admin)->post('/notifications/recipients/'.$r->id.'/toggle')->assertRedirect('/notifications');
        $this->assertFalse($r->fresh()->is_active);
        $this->actingAs($admin)->post('/notifications/recipients/'.$r->id.'/delete')->assertRedirect('/notifications');
        $this->assertModelMissing($r);
    }

    public function test_run_now_clear_logs_and_legacy_scope(): void
    {
        $user = $this->u('user', ['departemen_default' => 'MHO', 'allowed_departments' => 'MHO']);
        $this->actingAs($user)->post('/notifications/run-now')->assertRedirect('/notifications')->assertSessionHas('medquest_flash.message', 'Access denied. Only Superadmin can run the reminder scan manually.');
        $this->actingAs($user)->post('/notifications/clear-logs')->assertRedirect('/notifications')->assertSessionHas('medquest_flash.type', 'success');
    }

    public function test_add_recipient_action_normalizes_email_and_enforces_scope(): void
    {
        $user = $this->u('user', ['departemen_default' => 'MHO', 'allowed_departments' => 'MHO']);
        $res = app(AddRecipient::class)->execute(['email' => ' NEW@Example.Test ', 'label' => 'X', 'department' => 'GA'], $user);
        $this->assertSame('new@example.test', $res['recipient']->email);
        $this->assertSame('MHO', $res['recipient']->department);
    }
}
