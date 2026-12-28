<?php

namespace Tests\Feature;

use App\Actions\Agreements\BulkDeleteAgreements;
use App\Livewire\Settings\AuditLog\Index;
use App\Livewire\Settings\AuditLog\Show;
use App\Livewire\Settings\Roles\Edit as RoleEdit;
use App\Models\Agreement;
use App\Models\SmtpSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;


class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->superadmin = $this->makeUser('superadmin', 'Sari Audit');
            $this->actingAs($this->superadmin);
    }

    public function test_masks_secrets(): void
    {
        $this->superadmin->update(['password' => 'rahasia-baru-123']);
        SmtpSetting::query()->firstOrNew()->fill(['smtp_host' => 'mail.test', 'smtp_password' => 'smtp-rahasia'])->save();

        $logged = Activity::query()->get()->toJson();
        $passwordLog = Activity::query()->where('subject_type', User::class)->where('event', 'updated')->latest('id')->first();

        $this->assertSame('••••••', $passwordLog->attribute_changes['attributes']['password']);
        $this->assertStringNotContainsString('smtp-rahasia', $logged);
        $this->assertStringNotContainsString('$2y$', $logged);
    }

    public function test_records_each_bulk_deleted_agreement_and_keeps_its_name(): void
    {
        $ids = collect(['Kontrak A', 'Kontrak B'])
            ->map(fn (string $title) => Agreement::query()->create(['doc_type' => 'COOPERATION', 'document_title' => $title, 'department' => 'ITD', 'document_number' => 'N/A', 'customer' => 'PT Uji', 'product_description' => 'Uji', 'created_by_user_id' => $this->superadmin->id, 'created_by_code' => 'SUPT', 'created_by_log' => 'uji'])->id)
            ->all();

        $this->assertSame(2, app(BulkDeleteAgreements::class)->execute($ids, $this->superadmin));
        $this->assertSame(['Kontrak A', 'Kontrak B'], Activity::query()->where('event', 'deleted')->orderBy('id')->pluck('description')->all());
    }

    public function test_records_permission_changes_on_a_role_and_nothing_when_unchanged(): void
    {
        $role = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        Activity::query()->delete();

        Livewire::test(RoleEdit::class, ['role' => $role->id])->set('permissions', ['view-agreements'])->call('save');
        Livewire::test(RoleEdit::class, ['role' => $role->id])->call('save');

        $this->assertSame(1, Activity::query()->count());
        $this->assertSame(
            ['old' => ['permissions' => []], 'attributes' => ['permissions' => ['view-agreements']]],
            Activity::query()->first()->attribute_changes->toArray()
        );
    }

    public function test_is_superadmin_only(): void
    {
        $admin = $this->makeUser('admin', 'Budi Admin');
        $log = Activity::query()->first();

        $this->get(route('settings.audit-log.index'))->assertOk();
        $this->get(route('settings.audit-log.show', $log->id))->assertOk();
        $this->actingAs($admin)->get(route('settings.audit-log.index'))->assertRedirect();
        Livewire::test(Index::class)->assertDontSee($log->description);
        Livewire::test(Show::class, ['activity' => $log])->assertDontSee($log->description);
    }

    public function test_searches_by_who_did_it(): void
    {
        Activity::query()->delete();
        Agreement::query()->create(['doc_type' => 'COOPERATION', 'document_title' => 'Kontrak Cari', 'department' => 'ITD', 'document_number' => 'N/A', 'customer' => 'PT Uji', 'product_description' => 'Uji', 'created_by_user_id' => $this->superadmin->id, 'created_by_code' => 'SUPT', 'created_by_log' => 'uji']);

        Livewire::test(Index::class)->set('q', 'Sari')->call('applyFilters')->assertSee('Kontrak Cari')
            ->set('q', 'tidak-ada')->call('applyFilters')->assertDontSee('Kontrak Cari');
    }

    private function makeUser(string $role, string $name): User
    {
        $user = User::query()->create([
            'nama_lengkap' => $name,
            'kode_singkatan' => strtoupper(substr($role, 0, 3)).'T',
            'password' => 'password-awal',
            'role' => $role,
            'status' => 'approved',
        ]);
        $user->assignRole($role);

        return $user;
    }
}
