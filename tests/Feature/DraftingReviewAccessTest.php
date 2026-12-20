<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Services\Agreements\AgreementQuery;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class DraftingReviewAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_only_two_roles_superadmin_and_admin_with_create_account_restricted_to_superadmin(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $fjr = User::where('kode_singkatan', 'FJR')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();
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
        $this->get('/create')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Create')
            ->where('auth.user.role', 'admin')
            ->where('layout.pendingApprovalsCount', 0)
            ->where('allowedDocTypes', fn ($types) => collect($types)->contains('DRAFTING_REVIEW')
                && collect($types)->contains('COOPERATION')
                && collect($types)->contains('COMPANY')
                && collect($types)->contains('PRINCIPAL'))
        );

        $this->post('/change-password', [
            'current_password' => 'medquest123',
            'new_password' => 'newpass123',
            'confirm_password' => 'newpass123',
        ])->assertRedirect();

        $this->post('/logout')->assertRedirect(route('login'));
        Livewire::test(Login::class)
            ->set('identitas', 'DIAZ')
            ->set('password', 'newpass123')
            ->call('login');
        $this->assertAuthenticatedAs($diaz->fresh());

        $this->get('/user-approvals')->assertRedirect(route('agreements.index'));

        $this->post('/user-approvals/create-account', [
            'nama_lengkap' => 'Blocked Admin Attempt',
            'kode_singkatan' => 'BAA',
            'email' => 'baa@medquest.co.id',
            'departemen' => 'ALL',
            'role' => 'admin',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
        ])->assertRedirect();
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'BAA']);

        $this->actingAs($itd);
        $this->get('/user-approvals')->assertInertia(fn (Assert $page) => $page
            ->component('UserApprovals/Index')
            ->where('auth.user.role', 'superadmin')
            ->where('usersList', fn ($users) => collect($users)->every(fn ($u) => ! str_contains((string) $u['nama_lengkap'], 'MAS DYAS')))
        );

        $this->post('/user-approvals/create-account', [
            'nama_lengkap' => 'Superadmin Created Admin',
            'kode_singkatan' => 'SCA',
            'email' => '',
            'departemen' => 'ALL',
            'role' => 'admin',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'kode_singkatan' => 'SCA',
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $scaUser = User::where('kode_singkatan', 'SCA')->firstOrFail();
        $this->post('/user-approvals/'.$scaUser->id.'/delete')->assertRedirect();
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'SCA']);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'DIAS']);
    }

    public function test_superadmin_can_create_and_view_drafting_review(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $this->actingAs($itd);

        $this->get('/create')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Create')
            ->where('allowedDocTypes', fn ($types) => collect($types)->contains('DRAFTING_REVIEW'))
        );

        $this->post('/create', [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'customer' => 'PT Saba Indomedika',
            'product_description' => 'HISCL 5000',
            'form_of_agreement' => 'KSO',
            'document_number' => '002/KKO.PL/MBB/MJG/I/2022',
        ])->assertRedirect();

        $agreement = Agreement::where('customer', 'PT Saba Indomedika')->firstOrFail();
        $this->assertSame('DRAFTING_REVIEW', $agreement->doc_type);
        $this->assertSame('002/KKO.PL/MBB/MJG/I/2022', $agreement->document_number);

        $this->get('/detail/'.$agreement->id)->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Detail')
            ->where('id', $agreement->id)
            ->where('agr.document_number', '002/KKO.PL/MBB/MJG/I/2022')
            ->where('docType', 'DRAFTING_REVIEW')
        );
    }

    public function test_drafting_review_parent_linking_and_natural_order_051_051_1_051_2_052(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();

        $doc051 = Agreement::create([
            'doc_type' => 'DRAFTING_REVIEW',
            'no_urut_dokumen' => 1,
            'department' => 'HC',
            'document_number' => '051/KKO/HC/MJG/I/2025',
            'customer' => 'PT Alpha Medika',
            'product_description' => 'Produk Alpha',
            'form_of_agreement' => 'Perjanjian Kerjasama',
            'serial_number' => 'N/A',
            'effective_date_na' => 1,
            'expiry_date_na' => 1,
            'note' => 'N/A',
            'created_by_user_id' => $itd->id,
            'created_by_code' => 'ITD',
            'created_by_log' => 'ITD, 10 JAN 2025',
        ]);

        $doc052 = Agreement::create([
            'doc_type' => 'DRAFTING_REVIEW',
            'no_urut_dokumen' => 2,
            'department' => 'HC',
            'document_number' => '052/KKO/HC/MJG/II/2025',
            'customer' => 'PT Beta Sejahtera',
            'product_description' => 'Produk Beta',
            'form_of_agreement' => 'Perjanjian Kerjasama',
            'serial_number' => 'N/A',
            'effective_date_na' => 1,
            'expiry_date_na' => 1,
            'note' => 'N/A',
            'created_by_user_id' => $itd->id,
            'created_by_code' => 'ITD',
            'created_by_log' => 'ITD, 12 JAN 2025',
        ]);

        $this->actingAs($diaz);
        $this->post('/create', [
            'doc_type' => 'DRAFTING_REVIEW',
            'parent_agreement_id' => $doc051->id,
            'department' => 'HC',
            'customer' => 'PT Alpha Medika',
            'product_description' => 'Addendum I - Produk Alpha',
            'form_of_agreement' => 'Addendum',
        ])->assertRedirect();

        $this->post('/create', [
            'doc_type' => 'DRAFTING_REVIEW',
            'parent_agreement_id' => $doc051->id,
            'department' => 'HC',
            'customer' => 'PT Alpha Medika',
            'product_description' => 'Addendum II - Produk Alpha',
            'form_of_agreement' => 'Addendum',
        ])->assertRedirect();

        $child1 = Agreement::where('product_description', 'Addendum I - Produk Alpha')->firstOrFail();
        $child2 = Agreement::where('product_description', 'Addendum II - Produk Alpha')->firstOrFail();
        $this->assertSame($doc051->id, $child1->parent_agreement_id);
        $this->assertSame($doc051->id, $child2->parent_agreement_id);

        $this->actingAs($itd);
        $this->post('/agreements/'.$child1->id.'/document-number', [
            'document_number' => '051.1/KKO/HC/MJG/I/2025',
        ])->assertRedirect();

        $this->post('/agreements/'.$child2->id.'/document-number', [
            'document_number' => '051.2/KKO/HC/MJG/I/2025',
        ])->assertRedirect();

        $expected = [
            '051/KKO/HC/MJG/I/2025',
            '051.1/KKO/HC/MJG/I/2025',
            '051.2/KKO/HC/MJG/I/2025',
            '052/KKO/HC/MJG/II/2025',
        ];

        $this->actingAs($diaz);
        $this->get('/agreements?doc_type=DRAFTING_REVIEW')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('filters.selectedDocType', 'DRAFTING_REVIEW')
            ->where('agreements', function ($rows) use ($expected) {
                $numbers = collect($rows)->pluck('document_number')
                    ->filter(fn ($n) => in_array($n, $expected, true))
                    ->values()->all();

                return $numbers === $expected;
            })
        );

        $this->get('/export?doc_type=DRAFTING_REVIEW')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('filters.selectedDocType', 'DRAFTING_REVIEW')
            ->where('dataset', function ($dataset) use ($expected) {
                $texts = collect($dataset['rows'] ?? [])
                    ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))
                    ->filter(fn ($text) => in_array($text, $expected, true))
                    ->values()->all();

                return $texts === $expected;
            })
        );
    }

    public function test_sidebar_removes_process_links_and_drafting_review_supports_canceled_status(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();

        $this->actingAs($diaz);
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('filters.selectedDept', fn ($dept) => in_array($dept, ['ALL', ''], true))
        );

        $this->post('/create', [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'HC',
            'company_name' => 'Medquest Jaya Global',
            'customer' => 'PT Batal Sejahtera',
            'product_description' => 'Produk Batal',
            'form_of_agreement' => 'Perjanjian Kerjasama',
            'status_proses' => 'CANCELED',
        ])->assertRedirect();

        $canceledDoc = Agreement::where('customer', 'PT Batal Sejahtera')->firstOrFail();
        $this->assertSame('CANCELED', $canceledDoc->status_proses);
        $this->assertSame('Medquest Jaya Global', $canceledDoc->company_name);

        $this->get('/agreements?doc_type=DRAFTING_REVIEW&proses=CANCELED&company='.urlencode('Medquest Jaya Global'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Agreements/Index')
                ->where('filters.selectedProses', 'CANCELED')
                ->where('filters.companyOptions', fn ($companies) => collect($companies)->contains('Medquest Jaya Global')
                    && collect($companies)->contains('Medquest Mitra Global')
                    && collect($companies)->contains('Medquest Mitra Indonesia'))
                ->where('agreements', function ($rows) {
                    $row = collect($rows)->firstWhere('customer', 'PT Batal Sejahtera');

                    return $row !== null && $row['row_class'] === 'row-canceled' && $row['is_canceled'] === true;
                })
            );

        $this->get('/export?doc_type=DRAFTING_REVIEW&proses=CANCELED&company='.urlencode('Medquest Jaya Global'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Export/Index')
                ->where('dataset', function ($dataset) {
                    $hasDoc = collect($dataset['rows'] ?? [])->contains(function ($row) {
                        $texts = collect($row['cells'] ?? [])->pluck('text');

                        return $row['row_state'] === 'canceled'
                            && $texts->contains(fn ($text) => str_contains((string) $text, 'PT Batal Sejahtera'));
                    });

                    return $hasDoc && ($dataset['form_meta']['show_form_meta'] ?? false) === true;
                })
            );

        $this->get('/export?doc_type=DRAFTING_REVIEW&proses=CANCELED&company='.urlencode('Medquest Mitra Global'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Export/Index')
                ->where('dataset', function ($dataset) {
                    $hasDoc = collect($dataset['rows'] ?? [])->contains(function ($row) {
                        return collect($row['cells'] ?? [])->pluck('text')
                            ->contains(fn ($text) => str_contains((string) $text, 'PT Batal Sejahtera'));
                    });

                    return ! $hasDoc && ($dataset['form_meta']['show_form_meta'] ?? false) === false;
                })
            );

        $this->actingAs($itd);
        $this->post('/create', [
            'doc_type' => 'COOPERATION',
            'department' => 'HC',
            'customer' => 'PT Non Drafting',
            'product_description' => 'Produk Non Drafting',
            'status_proses' => 'CANCELED',
        ])->assertRedirect();

        $nonDraftDoc = Agreement::where('customer', 'PT Non Drafting')->firstOrFail();
        $this->assertSame('PENGAJUAN', $nonDraftDoc->status_proses);

        $this->get('/agreements?doc_type=COOPERATION')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('filters.selectedDocType', 'COOPERATION')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'PT Non Drafting'))
        );

        $this->post('/agreements/'.$canceledDoc->id.'/drafting-dates', [
            'requested_date' => '15/01/2022',
            'review_sent_1' => '19/01/2022',
            'review_received_1' => '25/01/2022',
            'review_sent_2' => "28/01/2022\n31/01/2022",
            'review_received_2' => '28/01/2022',
            'approval_print_date' => '02/02/2022',
        ])->assertRedirect();

        $this->assertSame("2022-01-28\n2022-01-31", $canceledDoc->fresh()->review_sent_2);

        $this->get('/agreements?doc_type=DRAFTING_REVIEW')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', function ($rows) use ($canceledDoc) {
                $row = collect($rows)->firstWhere('id', $canceledDoc->id);

                return $row !== null && $row['review_sent_2'] === "2022-01-28\n2022-01-31";
            })
        );
    }
    public function test_allowed_document_types_come_from_active_rows_and_keep_drafting_visibility_blocked(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $legacy = User::create([
            'nama_lengkap' => 'Legacy Drafting Viewer',
            'kode_singkatan' => 'LDV',
            'email' => 'ldv@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => 'user',
            'status' => 'approved',
        ]);
        $legacy->assignRole('user');

        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->assertSame(['COOPERATION', 'COMPANY', 'PRINCIPAL', 'LICENSE'], $legacy->allowedDocTypes());
        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW', 'LICENSE'],
            $itd->allowedDocTypes()
        );

        $drafting = Agreement::create([
            'doc_type' => 'DRAFTING_REVIEW',
            'no_urut_dokumen' => 1,
            'department' => 'HC',
            'document_number' => '099/KKO/HC/MJG/I/2025',
            'customer' => 'PT Drafting Viewer',
            'product_description' => 'Produk Drafting',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => $legacy->id,
            'created_by_code' => $legacy->kode_singkatan,
            'created_by_log' => 'LDV, 10 JAN 2025',
        ]);

        $this->assertFalse($legacy->can('view', $drafting));
        $visibleIds = app(AgreementQuery::class)
            ->visibleTo(DB::table('agreements'), $legacy)
            ->pluck('id')
            ->all();
        $this->assertNotContains($drafting->id, $visibleIds);
        $this->assertTrue($legacy->can('create', [Agreement::class, 'LICENSE']));
        $this->assertFalse($legacy->can('create', [Agreement::class, DocumentType::DRAFTING_REVIEW]));
    }

}
