<?php

namespace Tests\Feature;

use App\Livewire\Documents\Index;
use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AgreementQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $role, string $code, array $overrides = []): User
    {
        $user = User::create(array_merge([
            'nama_lengkap' => $role.' '.$code,
            'kode_singkatan' => $code,
            'email' => strtolower($code).'@example.test',
            'password' => 'medquest123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function makeAgreement(array $attrs = []): Agreement
    {
        $creator = $attrs['creator'] ?? $this->makeUser('admin', 'TST'.random_int(100, 999));
        unset($attrs['creator']);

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

    private function dashboard(User $user, array $query = []): array
    {
        $request = Request::create('/documents', 'GET', $query);

        return app(AgreementQuery::class)->dashboard($request, $user);
    }

    public function test_visible_to_scopes_privileged_and_legacy_users(): void
    {
        $admin = $this->makeUser('admin', 'ADM1');
        $legacy = $this->makeUser('user', 'USR1', [
            'departemen_default' => 'MHO',
        ]);
        $allAllowed = $this->makeUser('user', 'USR2', [
            'departemen_default' => 'ALL',
        ]);

        $own = $this->makeAgreement(['department' => 'MBB', 'creator' => $legacy, 'document_number' => 'OWN']);
        $byCode = $this->makeAgreement(['department' => 'MBB', 'creator' => $admin, 'created_by_code' => 'USR1', 'document_number' => 'BYCODE']);
        $deptAllowed = $this->makeAgreement(['department' => 'MHO', 'creator' => $admin, 'document_number' => 'DEPT']);
        $otherDept = $this->makeAgreement(['department' => 'RA', 'creator' => $admin, 'document_number' => 'OTHER']);
        $drafting = $this->makeAgreement(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'MBB', 'creator' => $legacy, 'document_number' => 'DR']);

        $visibleForLegacy = app(AgreementQuery::class)
            ->visibleTo(DB::table('agreements'), $legacy)
            ->pluck('id')->all();
        sort($visibleForLegacy);
        $this->assertSame([$own->id, $byCode->id, $deptAllowed->id, $otherDept->id], $visibleForLegacy);

        $visibleAll = app(AgreementQuery::class)
            ->visibleTo(DB::table('agreements'), $allAllowed)
            ->pluck('id')->all();
        sort($visibleAll);
        $this->assertSame([$own->id, $byCode->id, $deptAllowed->id, $otherDept->id], $visibleAll);
        $this->assertNotContains($drafting->id, $visibleAll);

        $visibleAdmin = app(AgreementQuery::class)
            ->visibleTo(DB::table('agreements'), $admin)
            ->pluck('id')->all();
        $this->assertCount(5, $visibleAdmin);
    }

    public function test_dashboard_filters_counts_and_stats(): void
    {
        $admin = $this->makeUser('admin', 'ADM2');
        $today = now()->startOfDay();

        $a = $this->makeAgreement([
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'customer' => 'Alpha Hospital',
            'document_number' => 'DOC-A',
            'status_proses' => 'PENGAJUAN',
            'expiry_date' => $today->copy()->addDays(20)->toDateString(),
            'expiry_date_na' => 0,
            'serial_number' => 'SN-XYZ',
            'creator' => $admin,
        ]);
        $b = $this->makeAgreement([
            'department' => 'MBB',
            'company_name' => 'Other Co',
            'customer' => 'Beta Clinic',
            'document_number' => 'DOC-B',
            'status_proses' => 'BERJALAN',
            'expiry_date' => $today->copy()->addDays(50)->toDateString(),
            'expiry_date_na' => 0,
            'creator' => $admin,
        ]);
        $c = $this->makeAgreement([
            'doc_type' => 'COMPANY',
            'department' => 'LAC',
            'document_title' => 'Gamma License',
            'customer' => 'Ministry',
            'product_description' => 'Gamma License',
            'issued_by' => 'Ministry',
            'document_number' => 'DOC-C',
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => $today->toDateString(),
            'expiry_date' => $today->copy()->subDay()->toDateString(),
            'expiry_date_na' => 0,
            'creator' => $admin,
        ]);
        $d = $this->makeAgreement([
            'doc_type' => 'PRINCIPAL',
            'department' => 'RA',
            'principal_name' => 'Principal D',
            'customer' => 'Principal D',
            'document_number' => 'DOC-D',
            'status_proses' => 'BERJALAN',
            'expiry_date_na' => 1,
            'expiry_date' => null,
            'creator' => $admin,
        ]);
        $e = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '',
            'customer' => 'Draft Customer',
            'form_of_agreement' => 'KSO',
            'status_proses' => 'PENGAJUAN',
            'creator' => $admin,
        ]);

        $props = $this->dashboard($admin);
        $this->assertSame(5, $props['stats']['statTotal']);
        $this->assertSame(4, $props['stats']['statSafe']);
        $this->assertSame(2, $props['stats']['statDeadline']);
        $this->assertSame(0, $props['stats']['statUrgent']);
        $this->assertSame(1, $props['stats']['statExpired']);
        $this->assertSame(80, $props['stats']['pctSafe']);
        $this->assertSame(40, $props['stats']['pctDeadline']);
        $this->assertSame(0, $props['stats']['pctUrgent']);
        $this->assertSame(20, $props['stats']['pctExpired']);
        $this->assertSame([
            'countProsesAll' => 5,
            'countPengajuan' => 2,
            'countBerjalan' => 2,
            'countSelesai' => 1,
            'countCanceled' => 0,
        ], array_intersect_key($props['counts'], array_flip([
            'countProsesAll', 'countPengajuan', 'countBerjalan', 'countSelesai', 'countCanceled',
        ])));

        $this->assertSame('row-warning-soft', collect($props['agreements'])->firstWhere('id', $a->id)['row_class']);
        $this->assertSame('row-warning-soft', collect($props['agreements'])->firstWhere('id', $b->id)['row_class']);
        $this->assertSame('row-expired', collect($props['agreements'])->firstWhere('id', $c->id)['row_class']);
        $this->assertSame('row-active', collect($props['agreements'])->firstWhere('id', $d->id)['row_class']);
        $this->assertSame('row-active', collect($props['agreements'])->firstWhere('id', $e->id)['row_class']);

        $mho = $this->dashboard($admin, ['dept' => 'MHO']);
        $this->assertSame([$a->id], array_column($mho['agreements'], 'id'));

        $company = $this->dashboard($admin, ['company' => 'Medquest Jaya Global']);
        $this->assertSame([$a->id], array_column($company['agreements'], 'id'));

        $coop = $this->dashboard($admin, ['doc_type' => 'COOPERATION']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_column($coop['agreements'], 'id'));
        $this->assertSame('COOPERATION', $coop['filters']['selectedDocType']);

        $expired = $this->dashboard($admin, ['status' => 'EXPIRED']);
        $this->assertSame([$c->id], array_column($expired['agreements'], 'id'));

        $band = $this->dashboard($admin, ['status' => 'H90_60']);
        $this->assertSame([$b->id], array_column($band['agreements'], 'id'));

        $h7 = $this->dashboard($admin, ['status' => 'H30_14', 'date_field' => 'expiry_date']);
        $this->assertSame([$a->id], array_column($h7['agreements'], 'id'));

        $active = $this->dashboard($admin, ['status' => 'ACTIVE']);
        $this->assertEqualsCanonicalizing([$d->id, $e->id], array_column($active['agreements'], 'id'));

        $deadlines = $this->dashboard($admin, ['status' => 'DEADLINE_ALL']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_column($deadlines['agreements'], 'id'));

        $selesai = $this->dashboard($admin, ['proses' => 'SELESAI']);
        $this->assertSame([$c->id], array_column($selesai['agreements'], 'id'));

        $pendingDocNo = $this->dashboard($admin, ['pending_docno' => '1']);
        $this->assertSame([$e->id], array_column($pendingDocNo['agreements'], 'id'));
        $this->assertTrue($pendingDocNo['filters']['pendingDocNoOnly']);

        $search = $this->dashboard($admin, ['q' => 'SN-XYZ']);
        $this->assertSame([$a->id], array_column($search['agreements'], 'id'));

        $searchCustomer = $this->dashboard($admin, ['q' => 'Beta Clinic']);
        $this->assertSame([$b->id], array_column($searchCustomer['agreements'], 'id'));

        $companyOptions = $props['filters']['companyOptions'];
        $this->assertContains('Medquest Jaya Global', $companyOptions);
        $this->assertContains('Other Co', $companyOptions);
    }

    public function test_dashboard_date_range_is_swapped_and_date_fields_are_respected(): void
    {
        $admin = $this->makeUser('admin', 'ADM3');
        $today = now()->startOfDay();
        $a = $this->makeAgreement([
            'expiry_date' => $today->copy()->addDays(10)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(2)->toDateString(),
            'effective_date_na' => 0,
            'tanggal_selesai' => $today->copy()->subDays(5)->toDateString(),
            'creator' => $admin,
        ]);
        $b = $this->makeAgreement([
            'expiry_date' => $today->copy()->addDays(40)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(20)->toDateString(),
            'effective_date_na' => 0,
            'tanggal_selesai' => $today->copy()->addDays(1)->toDateString(),
            'creator' => $admin,
        ]);
        $c = $this->makeAgreement([
            'expiry_date_na' => 1,
            'expiry_date' => null,
            'effective_date_na' => 1,
            'effective_date' => null,
            'creator' => $admin,
        ]);

        $from = $today->copy()->addDays(30)->format('d/m/Y');
        $to = $today->copy()->addDays(5)->format('d/m/Y');
        $props = $this->dashboard($admin, [
            'date_field' => 'expiry_date',
            'date_from' => $from,
            'date_to' => $to,
        ]);
        $this->assertSame([$a->id], array_column($props['agreements'], 'id'));
        $this->assertSame($today->copy()->addDays(5)->format('d/m/Y'), $props['filters']['dateFrom']);
        $this->assertSame($from, $props['filters']['dateTo']);

        $byEffective = $this->dashboard($admin, [
            'date_field' => 'effective_date',
            'date_from' => $today->copy()->addDays(15)->format('d/m/Y'),
        ]);
        $this->assertSame([$b->id], array_column($byEffective['agreements'], 'id'));

        $byCompleted = $this->dashboard($admin, [
            'date_field' => 'tanggal_selesai',
            'date_to' => $today->copy()->subDays(1)->format('d/m/Y'),
        ]);
        $this->assertSame([$a->id], array_column($byCompleted['agreements'], 'id'));
    }

    public function test_dashboard_sorts_and_legacy_user_cannot_select_drafting(): void
    {
        $admin = $this->makeUser('admin', 'ADM4');
        $legacy = $this->makeUser('user', 'USR4', [
            'departemen_default' => 'MHO',
        ]);
        $today = now()->startOfDay();
        $old = $this->makeAgreement([
            'department' => 'MHO',
            'no_urut_dokumen' => 1,
            'expiry_date' => $today->copy()->addDays(20)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(10)->toDateString(),
            'effective_date_na' => 0,
            'tanggal_selesai' => $today->copy()->addDays(2)->toDateString(),
            'status_proses' => 'SELESAI',
            'creator' => $legacy,
        ]);
        $new = $this->makeAgreement([
            'department' => 'MHO',
            'no_urut_dokumen' => 2,
            'expiry_date' => $today->copy()->addDays(5)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(30)->toDateString(),
            'effective_date_na' => 0,
            'tanggal_selesai' => $today->copy()->addDays(1)->toDateString(),
            'status_proses' => 'SELESAI',
            'creator' => $legacy,
        ]);
        $na = $this->makeAgreement([
            'department' => 'MHO',
            'no_urut_dokumen' => 3,
            'expiry_date_na' => 1,
            'expiry_date' => null,
            'creator' => $legacy,
        ]);

        $newest = $this->dashboard($admin, ['sort' => 'newest']);
        $this->assertSame([$na->id, $new->id, $old->id], array_column($newest['agreements'], 'id'));
        $oldest = $this->dashboard($admin, ['sort' => 'oldest']);
        $this->assertSame([$old->id, $new->id, $na->id], array_column($oldest['agreements'], 'id'));
        $deadlineAsc = $this->dashboard($admin, ['sort' => 'deadline_asc']);
        $this->assertSame([$new->id, $old->id, $na->id], array_column($deadlineAsc['agreements'], 'id'));
        $deadlineDesc = $this->dashboard($admin, ['sort' => 'deadline_desc']);
        $this->assertSame([$old->id, $new->id, $na->id], array_column($deadlineDesc['agreements'], 'id'));
        $effectiveAsc = $this->dashboard($admin, ['sort' => 'effective_asc']);
        $this->assertSame([$old->id, $new->id, $na->id], array_column($effectiveAsc['agreements'], 'id'));
        $completedDesc = $this->dashboard($admin, ['sort' => 'completed_desc']);
        $this->assertSame([$old->id, $new->id, $na->id], array_column($completedDesc['agreements'], 'id'));

        $this->makeAgreement(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'MHO', 'document_number' => '051', 'creator' => $admin]);
        $legacyDashboard = $this->dashboard($legacy, ['doc_type' => 'DRAFTING_REVIEW']);
        $this->assertSame('ALL', $legacyDashboard['filters']['selectedDocType']);
        $this->assertSame(3, $legacyDashboard['stats']['statTotal']);
    }

    public function test_dashboard_sorts_by_table_columns_and_direction(): void
    {
        $admin = $this->makeUser('admin', 'ADM7');
        $today = now()->startOfDay();
        $first = $this->makeAgreement([
            'department' => 'MHO',
            'document_number' => 'DOC-C',
            'customer' => 'Zeta Corp',
            'status_proses' => 'SELESAI',
            'expiry_date' => $today->copy()->addDays(20)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(10)->toDateString(),
            'effective_date_na' => 0,
            'creator' => $admin,
        ]);
        $second = $this->makeAgreement([
            'department' => 'MBB',
            'document_number' => 'DOC-A',
            'customer' => 'Alpha Corp',
            'status_proses' => 'BERJALAN',
            'expiry_date' => $today->copy()->addDays(5)->toDateString(),
            'expiry_date_na' => 0,
            'effective_date' => $today->copy()->addDays(30)->toDateString(),
            'effective_date_na' => 0,
            'creator' => $admin,
        ]);
        $third = $this->makeAgreement([
            'department' => 'FIN',
            'document_number' => 'DOC-B',
            'customer' => 'Beta Corp',
            'status_proses' => 'PENGAJUAN',
            'expiry_date_na' => 1,
            'expiry_date' => null,
            'creator' => $admin,
        ]);

        $byDocAsc = $this->dashboard($admin, ['sort' => 'document_number', 'dir' => 'asc']);
        $this->assertSame([$second->id, $third->id, $first->id], array_column($byDocAsc['agreements'], 'id'));
        $this->assertSame('document_number', $byDocAsc['filters']['selectedSort']);
        $this->assertSame('asc', $byDocAsc['filters']['selectedDirection']);

        $byDocDesc = $this->dashboard($admin, ['sort' => 'document_number', 'dir' => 'desc']);
        $this->assertSame([$first->id, $third->id, $second->id], array_column($byDocDesc['agreements'], 'id'));
        $this->assertSame('desc', $byDocDesc['filters']['selectedDirection']);

        $byDetail = $this->dashboard($admin, ['sort' => 'detail', 'dir' => 'desc']);
        $this->assertSame([$first->id, $third->id, $second->id], array_column($byDetail['agreements'], 'id'));

        $byDepartment = $this->dashboard($admin, ['sort' => 'department', 'dir' => 'desc']);
        $this->assertSame([$first->id, $second->id, $third->id], array_column($byDepartment['agreements'], 'id'));

        $byStatus = $this->dashboard($admin, ['sort' => 'status', 'dir' => 'asc']);
        $this->assertSame([$second->id, $third->id, $first->id], array_column($byStatus['agreements'], 'id'));

        $byExpiryDesc = $this->dashboard($admin, ['sort' => 'expiry', 'dir' => 'desc']);
        $this->assertSame([$first->id, $second->id, $third->id], array_column($byExpiryDesc['agreements'], 'id'));

        $byEffectiveAsc = $this->dashboard($admin, ['sort' => 'effective', 'dir' => 'asc']);
        $this->assertSame([$first->id, $second->id, $third->id], array_column($byEffectiveAsc['agreements'], 'id'));
    }

    public function test_dashboard_drafting_natural_order_pagination_and_presenter(): void
    {
        $admin = $this->makeUser('admin', 'ADM5');
        $other = $this->makeUser('admin', 'ADM6');
        $parent = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '051',
            'status_proses' => 'BERJALAN',
            'creator' => $other,
        ]);
        $child1 = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '051.1',
            'parent_agreement_id' => $parent->id,
            'status_proses' => 'BERJALAN',
            'creator' => $admin,
        ]);
        $child2 = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '051.2',
            'parent_agreement_id' => $parent->id,
            'status_proses' => 'CANCELED',
            'creator' => $admin,
        ]);
        $next = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '052',
            'status_proses' => 'PENGAJUAN',
            'creator' => $admin,
        ]);
        $pending = $this->makeAgreement([
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '',
            'parent_agreement_id' => $parent->id,
            'status_proses' => 'PENGAJUAN',
            'creator' => $admin,
        ]);

        $props = $this->dashboard($admin, ['doc_type' => 'DRAFTING_REVIEW']);
        $this->assertSame(
            [$parent->id, $pending->id, $child1->id, $child2->id, $next->id],
            array_column($props['agreements'], 'id')
        );
        $this->assertArrayHasKey($pending->id, $props['suggestedChildDocNos']);
        $this->assertSame('051.3', $props['suggestedChildDocNos'][$pending->id]);
        $this->assertArrayHasKey($parent->id, $props['draftingParentMap']);

        $pendingRow = $props['agreements'][1];
        foreach ([
            'expiry_info', 'status_meta', 'type_label', 'row_class', 'effective_formatted',
            'expiry_formatted', 'status_label', 'status_badge_class', 'parent_doc',
            'suggested_child_doc_no', 'is_canceled', 'updated_by_me',
        ] as $key) {
            $this->assertArrayHasKey($key, $pendingRow);
        }
        $this->assertArrayNotHasKey('type_meta', $pendingRow);
        $this->assertTrue($pendingRow['updated_by_me']);
        $this->assertSame('row-active', $props['agreements'][3]['row_class']);
        $this->assertTrue($props['agreements'][3]['is_canceled']);
        $this->assertSame($parent->id, $props['agreements'][2]['parent_doc']['id']);
        $this->assertSame('051.3', $props['agreements'][1]['suggested_child_doc_no']);
        $this->assertSame('Submission', $pendingRow['status_label']);
        $this->assertSame('badge-pengajuan', $pendingRow['status_badge_class']);
        $this->assertSame('LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS', $pendingRow['type_label']);

        $paginated = $this->dashboard($admin, ['perPage' => 15]);
        $this->assertSame(15, $paginated['pagination']['perPage']);
        $this->assertSame(1, $paginated['pagination']['currentPage']);
        $this->assertSame(1, $paginated['pagination']['totalPages']);
        $this->assertSame(5, $paginated['pagination']['total']);

        for ($i = 0; $i < 17; $i++) {
            $this->makeAgreement(['department' => 'MHO', 'creator' => $admin]);
        }
        $page1 = $this->dashboard($admin);
        $this->assertCount(15, $page1['agreements']);
        $this->assertSame(22, $page1['pagination']['total']);
        $this->assertSame(2, $page1['pagination']['totalPages']);
        $page2 = $this->dashboard($admin, ['p' => 2]);
        $this->assertCount(7, $page2['agreements']);
        $this->assertSame(2, $page2['pagination']['currentPage']);
        $page999 = $this->dashboard($admin, ['p' => 999]);
        $this->assertSame(2, $page999['pagination']['currentPage']);
    }

    public function test_dashboard_clamps_per_page_to_safe_bounds(): void
    {
        $admin = $this->makeUser('admin', 'ADM8');
        for ($i = 0; $i < 3; $i++) {
            $this->makeAgreement(['creator' => $admin]);
        }

        $request = Request::create('/documents', 'GET');
        $query = app(AgreementQuery::class);

        $zero = $query->dashboard($request, $admin, 0);
        $this->assertSame(1, $zero['pagination']['perPage']);
        $this->assertCount(1, $zero['agreements']);
        $this->assertSame(3, $zero['pagination']['totalPages']);

        $negative = $query->dashboard($request, $admin, -5);
        $this->assertSame(1, $negative['pagination']['perPage']);
        $this->assertCount(1, $negative['agreements']);

        $large = $query->dashboard($request, $admin, 500);
        $this->assertSame(100, $large['pagination']['perPage']);
        $this->assertCount(3, $large['agreements']);
    }

    public function test_upcoming_deadlines_and_export_filters_respect_scope_and_range(): void
    {
        $admin = $this->makeUser('admin', 'ADM7');
        $legacy = $this->makeUser('user', 'USR7', [
            'departemen_default' => 'MHO',
        ]);
        $today = now()->startOfDay();

        $d0 = $this->makeAgreement([
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'expiry_date' => $today->toDateString(),
            'expiry_date_na' => 0,
            'creator' => $legacy,
        ]);
        $d5 = $this->makeAgreement([
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'expiry_date' => $today->copy()->addDays(5)->toDateString(),
            'expiry_date_na' => 0,
            'creator' => $legacy,
        ]);
        $d90 = $this->makeAgreement([
            'department' => 'MBB',
            'company_name' => 'Other Co',
            'expiry_date' => $today->copy()->addDays(90)->toDateString(),
            'expiry_date_na' => 0,
            'creator' => $admin,
        ]);
        $this->makeAgreement(['department' => 'MHO', 'expiry_date' => $today->copy()->addDays(91)->toDateString(), 'expiry_date_na' => 0, 'creator' => $legacy]);
        $this->makeAgreement(['department' => 'MHO', 'expiry_date' => $today->copy()->subDay()->toDateString(), 'expiry_date_na' => 0, 'creator' => $legacy]);
        $this->makeAgreement(['department' => 'MHO', 'expiry_date_na' => 1, 'expiry_date' => null, 'creator' => $legacy]);

        $query = app(AgreementQuery::class);
        $items = $query->upcomingDeadlineItems($admin);
        $this->assertSame([$d0->id, $d5->id, $d90->id], array_column($items, 'id'));
        $this->assertSame([0, 5, 90], array_column($items, 'sisa_hari'));

        $mhoItems = $query->upcomingDeadlineItems($admin, 'MHO');
        $this->assertSame([$d0->id, $d5->id], array_column($mhoItems, 'id'));
        $companyItems = $query->upcomingDeadlineItems($admin, 'ALL', null, null, 'Other Co');
        $this->assertSame([$d90->id], array_column($companyItems, 'id'));

        $legacyItems = $query->upcomingDeadlineItems($legacy);
        $this->assertSame([$d0->id, $d5->id, $d90->id], array_column($legacyItems, 'id'));

        $ranged = $query->upcomingDeadlineItems(
            $admin,
            'ALL',
            $today->copy()->addDays(1)->toDateString(),
            $today->copy()->addDays(30)->toDateString()
        );
        $this->assertSame([$d5->id], array_column($ranged, 'id'));

        $export = $query->filteredForExport(Request::create('/export', 'GET', ['dept' => 'MHO']), $legacy);
        $this->assertSame('MHO', $export['filters']['selectedDept']);
        $this->assertSame(5, count($export['allMatchingAgreements']));
    }

    public function test_custom_active_document_type_appears_in_filters_and_presenter_label(): void
    {
        $admin = $this->makeUser('admin', 'ADM9');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $custom = $this->makeAgreement([
            'doc_type' => 'LICENSE',
            'document_number' => 'LIC-900',
            'department' => 'MHO',
            'creator' => $admin,
        ]);

        $props = $this->dashboard($admin, ['doc_type' => 'LICENSE']);
        $this->assertSame('LICENSE', $props['filters']['selectedDocType']);
        $row = collect($props['agreements'])->firstWhere('id', $custom->id);
        $this->assertNotNull($row);
        $this->assertSame('License Agreement', $row['type_label']);
        $this->assertArrayNotHasKey('type_meta', $row);

        $inactiveProps = $this->dashboard($admin, ['doc_type' => 'RETIRED']);
        $this->assertSame('ALL', $inactiveProps['filters']['selectedDocType']);
    }

    public function test_department_column_falls_back_to_company_code_without_departments(): void
    {
        $admin = $this->makeUser('admin', 'ADM1');
        $parent = Company::firstOrCreate(['kode_company' => 'MJG'], ['nama_company' => 'Medquest Jaya Global']);
        Company::firstOrCreate(['kode_company' => 'MMG'], ['nama_company' => 'Medquest Mitra Global']);
        Department::firstOrCreate(['kode_dept' => 'MHO'], ['nama_dept' => 'MHO'])->forceFill(['company_id' => $parent->id])->save();

        foreach (['Medquest Jaya Global', 'Medquest Mitra Global', null] as $company) {
            $this->makeAgreement(['creator' => $admin, 'company_name' => $company]);
        }

        $shown = array_column($this->dashboard($admin)['agreements'], 'org_code', 'company_name');
        $this->assertSame('MHO', $shown['Medquest Jaya Global']);
        $this->assertSame('MMG', $shown['Medquest Mitra Global']);
        $this->assertSame('MHO', $shown['']);
    }

    public function test_documents_table_shows_row_count_and_pages_through_results(): void
    {
        $admin = $this->makeUser('admin', 'ADM1');
        foreach (range(1, 16) as $i) {
            $this->makeAgreement(['creator' => $admin]);
        }

        Livewire::actingAs($admin)->test(Index::class)
            ->assertSee('Showing 1 to 15 of 16 results')
            ->assertSee('Rows per page')
            ->call('nextPage', 'p')
            ->assertSee('Showing 16 to 16 of 16 results')
            ->call('previousPage', 'p')
            ->assertSet('page', 1)
            ->set('perPage', 25)
            ->assertSee('Showing 1 to 16 of 16 results');
    }

    public function test_expiry_cards_filter_documents_and_keep_their_counts(): void
    {
        $admin = $this->makeUser('admin', 'ADM3');
        foreach (['SOON-10' => 10, 'LATER-50' => 50, 'PAST-1' => -1, 'FAR-200' => 200] as $number => $days) {
            $this->makeAgreement([
                'creator' => $admin,
                'document_number' => $number,
                'expiry_date' => today()->addDays($days)->toDateString(),
                'expiry_date_na' => 0,
            ]);
        }

        $component = Livewire::actingAs($admin)->test(Index::class);

        foreach (['SAFE' => 3, 'DEADLINE_ALL' => 2, 'URGENT' => 1, 'EXPIRED' => 1] as $band => $count) {
            $component->call('filterByExpiry', $band)->assertSet('status', $band);
            $this->assertCount($count, $component->viewData('agreements'), $band);
            $this->assertSame(4, $component->viewData('stats')['statTotal']);
            $this->assertSame(3, $component->viewData('stats')['statSafe']);
        }

        $component->call('filterByExpiry', 'EXPIRED')->assertSet('status', 'ALL');
        $this->assertCount(4, $component->viewData('agreements'));
    }

    public function test_documents_table_shows_and_sorts_by_created_at(): void
    {
        $admin = $this->makeUser('admin', 'ADM1');
        $newer = $this->makeAgreement(['creator' => $admin]);
        $older = $this->makeAgreement(['creator' => $admin]);
        DB::table('agreements')->where('id', $newer->id)->update(['created_at' => '2026-03-05 14:07:09']);
        DB::table('agreements')->where('id', $older->id)->update(['created_at' => '2026-01-02 08:00:01']);

        $rows = $this->dashboard($admin, ['sort' => 'created', 'dir' => 'asc'])['agreements'];
        $this->assertSame([$older->id, $newer->id], array_column($rows, 'id'));

        Livewire::actingAs($admin)->test(\App\Livewire\Documents\Index::class)
            ->assertSeeInOrder(['Created At', 'Effective'])
            ->assertSee('05 March 2026')
            ->assertSee('14:07:09');
    }
}
