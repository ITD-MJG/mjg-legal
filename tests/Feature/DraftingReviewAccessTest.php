<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftingReviewAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_two_roles_superadmin_and_admin_with_create_account_restricted_to_superadmin(): void
    {
        $itd   = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $fjr   = User::where('kode_singkatan', 'FJR')->firstOrFail();
        $diaz  = User::where('kode_singkatan', 'DIAZ')->firstOrFail();
        $lintg = User::where('kode_singkatan', 'LINTG')->firstOrFail();

        $this->assertSame(4, User::count());
        $this->assertSame('superadmin', $itd->role);
        $this->assertSame('admin', $fjr->role);
        $this->assertSame('admin', $diaz->role);
        $this->assertSame('admin', $lintg->role);
        $this->assertNull($fjr->email);
        $this->assertNull($diaz->email);
        $this->assertNull($lintg->email);
        $this->assertNull($itd->email);

        $this->actingAs($diaz);
        $createView = $this->get('/?page=create');
        $createView->assertStatus(200);
        $createView->assertSee('DRAFTING_REVIEW');
        $createView->assertSee('1. COOPERATION AGREEMENT');
        $createView->assertSee('2. ORIGINAL COMPANY DOC');
        $createView->assertSee('3. PRINCIPAL DOCUMENT');
        $createView->assertDontSee('Account Approvals');
        $createView->assertSee('Change My Password');

        $this->post('/?page=change_password', [
            'current_password' => 'medquest123',
            'new_password'     => 'newpass123',
            'confirm_password' => 'newpass123',
        ])->assertRedirect();

        $this->post('/?page=logout')->assertRedirect();
        $this->post('/?page=login', [
            'identitas' => 'DIAZ',
            'password'  => 'newpass123',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($diaz->fresh());

        $adminApprovals = $this->get('/?page=user_approvals');
        $adminApprovals->assertRedirect();

        $this->post('/?page=user_approvals', [
            'action'           => 'create_account',
            'nama_lengkap'     => 'Blocked Admin Attempt',
            'kode_singkatan'   => 'BAA',
            'email'            => 'baa@medquest.co.id',
            'departemen'       => 'ALL',
            'role'             => 'admin',
            'password'         => 'secret123',
            'password_confirm' => 'secret123',
        ])->assertRedirect();
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'BAA']);

        $this->actingAs($itd);
        $superApprovals = $this->get('/?page=user_approvals')->assertStatus(200);
        $superApprovals->assertSee('Account Approvals');
        $superApprovals->assertSee('Create New Account');
        $superApprovals->assertSee('id="modalCreateAccount"', false);
        $superApprovals->assertDontSee('MAS DYAS (DRAFTING REVIEW)');

        $this->post('/?page=user_approvals', [
            'action'           => 'create_account',
            'nama_lengkap'     => 'Superadmin Created Admin',
            'kode_singkatan'   => 'SCA',
            'email'            => '',
            'departemen'       => 'ALL',
            'role'             => 'admin',
            'password'         => 'secret123',
            'password_confirm' => 'secret123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'kode_singkatan' => 'SCA',
            'role'           => 'admin',
            'status'         => 'approved',
        ]);

        $scaUser = User::where('kode_singkatan', 'SCA')->firstOrFail();
        $this->post('/?page=user_approvals', [
            'action'  => 'delete',
            'user_id' => $scaUser->id,
        ])->assertRedirect();
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'SCA']);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'DIAS']);
    }

    public function test_superadmin_can_create_and_view_drafting_review(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $this->actingAs($itd);

        $createPage = $this->get('/?page=create');
        $createPage->assertStatus(200);
        $createPage->assertSee('DRAFTING_REVIEW');
        $createPage->assertSee('1. COOPERATION AGREEMENT');

        $okPost = $this->post('/?page=create', [
            'doc_type'            => 'DRAFTING_REVIEW',
            'department'          => 'MBB',
            'customer'            => 'PT Saba Indomedika',
            'product_description' => 'HISCL 5000',
            'form_of_agreement'   => 'KSO',
            'document_number'     => '002/KKO.PL/MBB/MJG/I/2022',
        ]);
        $okPost->assertRedirect();
        $this->assertDatabaseHas('agreements', [
            'doc_type'        => 'DRAFTING_REVIEW',
            'customer'        => 'PT Saba Indomedika',
            'document_number' => '002/KKO.PL/MBB/MJG/I/2022',
        ]);
    }

    public function test_drafting_review_parent_linking_and_natural_order_051_051_1_051_2_052(): void
    {
        $itd  = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();

        $doc051 = Agreement::create([
            'doc_type'            => 'DRAFTING_REVIEW',
            'no_urut_dokumen'     => 1,
            'department'          => 'HC',
            'document_number'     => '051/KKO/HC/MJG/I/2025',
            'customer'            => 'PT Alpha Medika',
            'product_description' => 'Produk Alpha',
            'form_of_agreement'   => 'Perjanjian Kerjasama',
            'serial_number'       => 'N/A',
            'effective_date_na'   => 1,
            'expiry_date_na'      => 1,
            'note'                => 'N/A',
            'created_by_user_id'  => $itd->id,
            'created_by_code'     => 'ITD',
            'created_by_log'      => 'ITD, 10 JAN 2025',
        ]);

        $doc052 = Agreement::create([
            'doc_type'            => 'DRAFTING_REVIEW',
            'no_urut_dokumen'     => 2,
            'department'          => 'HC',
            'document_number'     => '052/KKO/HC/MJG/II/2025',
            'customer'            => 'PT Beta Sejahtera',
            'product_description' => 'Produk Beta',
            'form_of_agreement'   => 'Perjanjian Kerjasama',
            'serial_number'       => 'N/A',
            'effective_date_na'   => 1,
            'expiry_date_na'      => 1,
            'note'                => 'N/A',
            'created_by_user_id'  => $itd->id,
            'created_by_code'     => 'ITD',
            'created_by_log'      => 'ITD, 12 JAN 2025',
        ]);

        $this->actingAs($diaz);
        $this->post('/?page=create', [
            'doc_type'            => 'DRAFTING_REVIEW',
            'parent_agreement_id' => $doc051->id,
            'department'          => 'HC',
            'customer'            => 'PT Alpha Medika',
            'product_description' => 'Addendum I - Produk Alpha',
            'form_of_agreement'   => 'Addendum',
        ])->assertRedirect();

        $this->post('/?page=create', [
            'doc_type'            => 'DRAFTING_REVIEW',
            'parent_agreement_id' => $doc051->id,
            'department'          => 'HC',
            'customer'            => 'PT Alpha Medika',
            'product_description' => 'Addendum II - Produk Alpha',
            'form_of_agreement'   => 'Addendum',
        ])->assertRedirect();

        $child1 = Agreement::where('product_description', 'Addendum I - Produk Alpha')->firstOrFail();
        $child2 = Agreement::where('product_description', 'Addendum II - Produk Alpha')->firstOrFail();

        $this->actingAs($itd);
        $this->post('/?page=agreements', [
            'action'          => 'fill_document_number',
            'agreement_id'    => $child1->id,
            'document_number' => '051.1/KKO/HC/MJG/I/2025',
        ])->assertRedirect();

        $this->post('/?page=agreements', [
            'action'          => 'fill_document_number',
            'agreement_id'    => $child2->id,
            'document_number' => '051.2/KKO/HC/MJG/I/2025',
        ])->assertRedirect();

        $this->actingAs($diaz);
        foreach (['/?page=agreements&doc_type=DRAFTING_REVIEW', '/?page=export&doc_type=DRAFTING_REVIEW'] as $url) {
            $html = $this->get($url)->assertStatus(200)->getContent();
            $tbodyPos = strpos($html, '<tbody>');
            $this->assertNotFalse($tbodyPos, "Expected <tbody> on {$url}");
            $tableHtml = substr($html, $tbodyPos);

            $p051  = strpos($tableHtml, '051/KKO/HC/MJG/I/2025');
            $p0511 = strpos($tableHtml, '051.1/KKO/HC/MJG/I/2025');
            $p0512 = strpos($tableHtml, '051.2/KKO/HC/MJG/I/2025');
            $p052  = strpos($tableHtml, '052/KKO/HC/MJG/II/2025');

            $this->assertNotFalse($p051);
            $this->assertNotFalse($p0511);
            $this->assertNotFalse($p0512);
            $this->assertNotFalse($p052);
            $this->assertTrue($p051 < $p0511 && $p0511 < $p0512 && $p0512 < $p052);
        }
    }

    public function test_sidebar_removes_process_links_and_drafting_review_supports_canceled_status(): void
    {
        $itd  = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();

        $this->actingAs($diaz);
        $dashHtml = $this->get('/?page=agreements')->assertStatus(200)->getContent();
        $sidebarStart = strpos($dashHtml, '<aside class="app-sidebar');
        $sidebarEnd   = strpos($dashHtml, '</aside>');
        $this->assertNotFalse($sidebarStart);
        $this->assertNotFalse($sidebarEnd);
        $sidebarHtml = substr($dashHtml, $sidebarStart, $sidebarEnd - $sidebarStart);

        $this->assertStringNotContainsString('proses=PENGAJUAN', $sidebarHtml);
        $this->assertStringNotContainsString('proses=BERJALAN', $sidebarHtml);
        $this->assertStringNotContainsString('proses=SELESAI', $sidebarHtml);
        $this->assertStringNotContainsString('deptSubmenu', $sidebarHtml);
        $this->assertStringNotContainsString('fas fa-spinner fa-spin', $dashHtml);
        $this->assertStringContainsString('Filter Department:', $dashHtml);
        $this->assertStringContainsString('Document Status', $dashHtml);
        $this->assertStringContainsString('id="btnToggleStatusBar"', $dashHtml);
        $this->assertStringContainsString('id="btnThemeToggle"', $dashHtml);
        $this->assertStringNotContainsString('mq-topbar-dept', $dashHtml);
        $this->assertStringContainsString('id="statusExtraPills" class="d-none', $dashHtml);

        $this->post('/?page=create', [
            'doc_type'            => 'DRAFTING_REVIEW',
            'department'          => 'HC',
            'company_name'        => 'Medquest Jaya Global',
            'customer'            => 'PT Batal Sejahtera',
            'product_description' => 'Produk Batal',
            'form_of_agreement'   => 'Perjanjian Kerjasama',
            'status_proses'       => 'CANCELED',
        ])->assertRedirect();

        $canceledDoc = Agreement::where('customer', 'PT Batal Sejahtera')->firstOrFail();
        $this->assertSame('CANCELED', $canceledDoc->status_proses);
        $this->assertSame('Medquest Jaya Global', $canceledDoc->company_name);

        $canceledDash = $this->get('/?page=agreements&doc_type=DRAFTING_REVIEW&proses=CANCELED&company=' . urlencode('Medquest Jaya Global'))->assertStatus(200);
        $canceledDash->assertSee('PT Batal Sejahtera');
        $canceledDash->assertSee('Medquest Jaya Global');
        $canceledDash->assertSee('Medquest Mitra Global');
        $canceledDash->assertSee('Medquest Mitra Indonesia');
        $canceledDash->assertSee('id="btnToggleCompanyBar"', false);
        $canceledDash->assertSee('row-canceled', false);
        $canceledDash->assertSee('Canceled');

        $exportHtml = $this->get('/?page=export&doc_type=DRAFTING_REVIEW&proses=CANCELED&company=' . urlencode('Medquest Jaya Global'))->assertStatus(200);
        $exportHtml->assertSee('PT Batal Sejahtera');
        $exportHtml->assertSee('Medquest Jaya Global');
        $exportHtml->assertSee('Doc. No.');
        $exportHtml->assertSee('mq-row-canceled', false);

        $wrongCompanyExport = $this->get('/?page=export&doc_type=DRAFTING_REVIEW&proses=CANCELED&company=' . urlencode('Medquest Mitra Global'))->assertStatus(200);
        $wrongCompanyExport->assertDontSee('PT Batal Sejahtera');
        $wrongHtml = $wrongCompanyExport->getContent();
        $hdrStart = strpos($wrongHtml, '<table class="mq-iso-header-table');
        $hdrEnd = strpos($wrongHtml, '</table>', (int) $hdrStart);
        $hdrSlice = substr($wrongHtml, (int) $hdrStart, (int) $hdrEnd - (int) $hdrStart);
        $this->assertStringNotContainsString('Doc. No.', $hdrSlice);
        $this->assertStringNotContainsString('Past Deadline / ED', $hdrSlice);

        $this->actingAs($itd);
        $this->post('/?page=create', [
            'doc_type'            => 'COOPERATION',
            'department'          => 'HC',
            'customer'            => 'PT Non Drafting',
            'product_description' => 'Produk Non Drafting',
            'status_proses'       => 'CANCELED',
        ])->assertRedirect();

        $nonDraftDoc = Agreement::where('customer', 'PT Non Drafting')->firstOrFail();
        $this->assertSame('PENGAJUAN', $nonDraftDoc->status_proses);

        $coopDash = $this->get('/?page=agreements&doc_type=COOPERATION')->assertStatus(200);
        $coopDash->assertSee('PT Non Drafting');
        $coopDash->assertSee('row-completed', false);
        $coopHtml = $coopDash->getContent();
        $this->assertStringContainsString('Document Types', $coopHtml);
        $this->assertStringContainsString('id="btnToggleDocTypeBar"', $coopHtml);
        $this->assertStringContainsString('id="docTypeExtraPills" class="d-none', $coopHtml);
        $this->assertStringNotContainsString('background:#10b981;"></span> Completed', $coopHtml);

        $this->post('/?page=agreements', [
            'action'              => 'update_drafting_dates',
            'agreement_id'        => $canceledDoc->id,
            'requested_date'      => '15/01/2022',
            'review_sent_1'       => '19/01/2022',
            'review_received_1'   => '25/01/2022',
            'review_sent_2'       => "28/01/2022\n31/01/2022",
            'review_received_2'   => '28/01/2022',
            'approval_print_date' => '02/02/2022',
        ])->assertRedirect();

        $this->assertSame("2022-01-28\n2022-01-31", $canceledDoc->fresh()->review_sent_2);

        $drDash = $this->get('/?page=agreements&doc_type=DRAFTING_REVIEW')->assertStatus(200);
        $drDash->assertSee('DATE OF REVIEW PROCESS');
        $drDash->assertSee('DATE OF APPROVAL PROCESS');
        $drDash->assertSee('DATE ARCHIVED BY LAC');
        $drDash->assertSee('mq-drafting-compact', false);
        $drDash->assertDontSee('mq-iso-table', false);
        $drDash->assertSee("28 JAN 2022\n31 JAN 2022");
    }
}
