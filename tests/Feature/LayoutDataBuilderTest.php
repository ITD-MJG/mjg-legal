<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Layout\LayoutDataBuilder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LayoutDataBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach ([
            ['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare'],
            ['kode_dept' => 'MBB', 'nama_dept' => 'Medical Blood Bank'],
            ['kode_dept' => 'GA', 'nama_dept' => 'General Affairs'],
        ] as $dept) {
            Department::create($dept);
        }
    }

    private function makeUser(string $role, string $code, array $overrides = []): User
    {
        $user = User::create(array_merge([
            'nama_lengkap' => $role.' '.$code,
            'kode_singkatan' => $code,
            'email' => strtolower($code).'@example.test',
            'password' => 'medquest123',
            'departemen_default' => 'ALL',
            'allowed_departments' => null,
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function makeAgreement(User $creator, array $attrs = []): Agreement
    {
        return Agreement::create(array_merge([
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
        ], $attrs));
    }

    private function makeNotification(User $user, Agreement $agreement, array $attrs = []): void
    {
        EmailNotification::create(array_merge([
            'agreement_id' => $agreement->id,
            'user_id' => $user->id,
            'recipient_email' => $user->email,
            'recipient_code' => $user->kode_singkatan,
            'tipe_notif' => 'H-30',
            'days_remaining' => 30,
            'subject' => 'Subject',
            'body_html' => '<p>Body</p>',
            'status_kirim' => 'SENT_GMAIL_SMTP',
            'is_read' => false,
            'sent_at' => now(),
        ], $attrs));
    }

    public function test_privileged_layout_counts_sidebar_and_badges(): void
    {
        $admin = $this->makeUser('admin', 'ADM');
        $today = now()->startOfDay();

        $a1 = $this->makeAgreement($admin, [
            'department' => 'MHO',
            'status_proses' => 'PENGAJUAN',
            'expiry_date' => $today->copy()->addDays(10)->toDateString(),
            'expiry_date_na' => 0,
        ]);
        $a2 = $this->makeAgreement($admin, ['department' => 'MBB', 'status_proses' => 'BERJALAN']);
        $a3 = $this->makeAgreement($admin, ['department' => 'GA', 'status_proses' => 'SELESAI']);
        $this->makeAgreement($admin, [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '',
            'status_proses' => 'PENGAJUAN',
        ]);
        $this->makeUser('user', 'PND', ['status' => 'pending', 'departemen_default' => 'MHO']);

        $this->makeNotification($admin, $a1);
        $this->makeNotification($admin, $a2, ['tipe_notif' => 'H-60']);

        $layout = app(LayoutDataBuilder::class)->forRequest(
            Request::create('/agreements', 'GET', ['dept' => 'MBB', 'proses' => 'BERJALAN']),
            $admin,
            'agreements'
        );

        $this->assertSame('agreements', $layout['currPage']);
        $this->assertSame('MBB', $layout['currDept']);
        $this->assertSame('BERJALAN', $layout['selectedProses']);
        $this->assertSame('ADM', $layout['user']['kode_singkatan']);
        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], $layout['allowedDocTypes']);
        $this->assertFalse($layout['isDraftingReviewUser']);
        $this->assertSame(1, $layout['pendingDraftingDocNoCount']);
        $this->assertSame(1, $layout['alertHCount']);
        $this->assertSame(2, $layout['totalNotifCount']);
        $this->assertCount(3, $layout['sidebarDepts']);
        $this->assertSame(['MHO' => 1, 'MBB' => 2, 'GA' => 1], $layout['userDeptCounts']);
        $this->assertSame(4, $layout['userTotalDocs']);
        $this->assertSame(2, $layout['userPengajuanDocs']);
        $this->assertSame(1, $layout['userBerjalanDocs']);
        $this->assertSame(1, $layout['userSelesaiDocs']);
        $this->assertSame(1, $layout['pendingApprovalsCount']);
    }

    public function test_legacy_layout_is_scoped_to_visible_documents_and_allowed_departments(): void
    {
        $admin = $this->makeUser('admin', 'ADM2');
        $legacy = $this->makeUser('user', 'USR', [
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);
        $otherLegacy = $this->makeUser('user', 'OTH', [
            'departemen_default' => 'GA',
            'allowed_departments' => 'GA',
        ]);

        $own = $this->makeAgreement($legacy, [
            'department' => 'MHO',
            'status_proses' => 'BERJALAN',
            'expiry_date' => now()->startOfDay()->addDays(10)->toDateString(),
            'expiry_date_na' => 0,
        ]);
        $other = $this->makeAgreement($otherLegacy, ['department' => 'MBB', 'status_proses' => 'PENGAJUAN']);
        $gaOwn = $this->makeAgreement($legacy, ['department' => 'GA', 'status_proses' => 'SELESAI']);
        $drafting = $this->makeAgreement($admin, [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MHO',
            'document_number' => '',
        ]);

        $this->makeNotification($legacy, $own);
        $this->makeNotification($otherLegacy, $other);
        $this->makeNotification($otherLegacy, $own, [
            'user_id' => $otherLegacy->id,
            'recipient_code' => 'OTH',
        ]);

        $layout = app(LayoutDataBuilder::class)->forRequest(
            Request::create('/agreements', 'GET', ['dept' => 'MHO', 'proses' => 'INVALID']),
            $legacy,
            'agreements'
        );

        $this->assertSame('ALL', $layout['selectedProses']);
        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL'], $layout['allowedDocTypes']);
        $this->assertSame(0, $layout['pendingDraftingDocNoCount']);
        $this->assertSame(0, $layout['pendingApprovalsCount']);
        $this->assertSame(2, $layout['userTotalDocs']);
        $this->assertSame(['MHO' => 1, 'GA' => 1], $layout['userDeptCounts']);
        $this->assertSame(1, $layout['userBerjalanDocs']);
        $this->assertSame(1, $layout['userSelesaiDocs']);
        // Own MHO doc + MHO doc visible through creator/dept scope; drafting excluded.
        $this->assertSame(2, $layout['totalNotifCount']);
        $this->assertSame(1, $layout['alertHCount']);
        // MHO allowed + GA with own doc; MBB hidden.
        $this->assertSame(['MHO', 'GA'], array_column($layout['sidebarDepts'], 'kode_dept'));
        $this->assertNotContains($drafting->id, [$own->id]);
    }
}
