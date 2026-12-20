<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Documents\Create as DocumentCreate;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Edit as DocumentEdit;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Export\Index as ExportIndex;
use App\Livewire\UserApprovals\Index as UserApprovalsIndex;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Services\Agreements\AgreementQuery;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    private function listing(User $user, array $query = []): object
    {
        return Livewire::actingAs($user)
            ->withQueryParams($query)
            ->test(DocumentsIndex::class);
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
        $this->get('/documents/create')
            ->assertOk()
            ->assertSeeLivewire(DocumentCreate::class)
            ->assertSee('DRAFTING_REVIEW');
        Livewire::actingAs($diaz)
            ->test(DocumentCreate::class)
            ->assertSet('allowedDocTypes', fn ($types) => collect($types)->contains('DRAFTING_REVIEW')
                && collect($types)->contains('COOPERATION')
                && collect($types)->contains('COMPANY')
                && collect($types)->contains('PRINCIPAL'));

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

        $this->get('/user-approvals')->assertRedirect(route('documents.index'));

        $this->actingAs($itd);
        $component = Livewire::test(UserApprovalsIndex::class);
        $this->actingAs($diaz);
        $component->set('nama_lengkap', 'Blocked Admin Attempt')
            ->set('kode_singkatan', 'BAA')
            ->set('email', 'baa@medquest.co.id')
            ->set('departemen', 'ALL')
            ->set('role', 'admin')
            ->set('password', 'secret123')
            ->set('password_confirm', 'secret123')
            ->call('createAccount');
        $toasts = session('toasts', []);
        $lastToast = is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
        $this->assertSame('Access denied. Only Superadmin can create new accounts.', $lastToast['description'] ?? null);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'BAA']);

        $this->actingAs($itd);
        $this->get('/user-approvals')
            ->assertOk()
            ->assertSeeLivewire(UserApprovalsIndex::class)
            ->assertSee('Account Approvals');
        Livewire::actingAs($itd)
            ->test(UserApprovalsIndex::class)
            ->assertViewHas('usersList', fn ($users) => collect($users)->every(fn ($u) => ! str_contains((string) $u['nama_lengkap'], 'MAS DYAS')));

        Livewire::actingAs($itd)
            ->test(UserApprovalsIndex::class)
            ->set('nama_lengkap', 'Superadmin Created Admin')
            ->set('kode_singkatan', 'SCA')
            ->set('email', '')
            ->set('departemen', 'ALL')
            ->set('role', 'admin')
            ->set('password', 'secret123')
            ->set('password_confirm', 'secret123')
            ->call('createAccount')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertDatabaseHas('users', [
            'kode_singkatan' => 'SCA',
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $scaUser = User::where('kode_singkatan', 'SCA')->firstOrFail();
        Livewire::actingAs($itd)
            ->test(UserApprovalsIndex::class)
            ->call('delete', $scaUser->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'SCA']);
        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'DIAS']);
    }

    public function test_superadmin_can_create_and_view_drafting_review(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $this->actingAs($itd);

        $this->get('/documents/create')
            ->assertOk()
            ->assertSeeLivewire(DocumentCreate::class);
        Livewire::actingAs($itd)
            ->test(DocumentCreate::class)
            ->assertSet('allowedDocTypes', fn ($types) => collect($types)->contains('DRAFTING_REVIEW'));

        Livewire::actingAs($itd)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'DRAFTING_REVIEW')
            ->set('department', 'MBB')
            ->set('customer', 'PT Saba Indomedika')
            ->set('product_description', 'HISCL 5000')
            ->set('form_of_agreement', 'KSO')
            ->set('document_number', '002/KKO.PL/MBB/MJG/I/2022')
            ->call('save')
            ->assertRedirect();

        $agreement = Agreement::where('customer', 'PT Saba Indomedika')->firstOrFail();
        $this->assertSame('DRAFTING_REVIEW', $agreement->doc_type);
        $this->assertSame('002/KKO.PL/MBB/MJG/I/2022', $agreement->document_number);

        $this->get('/documents/'.$agreement->uuid)
            ->assertOk()
            ->assertSeeLivewire(DocumentDetail::class)
            ->assertSee('002/KKO.PL/MBB/MJG/I/2022');
        $detail = Livewire::actingAs($itd)->test(DocumentDetail::class, ['document' => $agreement->uuid]);
        $this->assertSame($agreement->id, $detail->viewData('id'));
        $this->assertSame('DRAFTING_REVIEW', $detail->viewData('docType'));
        $this->assertSame('002/KKO.PL/MBB/MJG/I/2022', $detail->viewData('agr')['document_number']);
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
        foreach ([
            'Addendum I - Produk Alpha',
            'Addendum II - Produk Alpha',
        ] as $productDescription) {
            Livewire::actingAs($diaz)
                ->test(DocumentCreate::class)
                ->set('doc_type', 'DRAFTING_REVIEW')
                ->set('parent_agreement_id', $doc051->id)
                ->set('department', 'HC')
                ->set('customer', 'PT Alpha Medika')
                ->set('product_description', $productDescription)
                ->set('form_of_agreement', 'Addendum')
                ->call('save')
                ->assertRedirect();
        }
        $child1 = Agreement::where('product_description', 'Addendum I - Produk Alpha')->firstOrFail();
        $child2 = Agreement::where('product_description', 'Addendum II - Produk Alpha')->firstOrFail();
        $this->assertSame($doc051->id, $child1->parent_agreement_id);
        $this->assertSame($doc051->id, $child2->parent_agreement_id);

        $this->actingAs($itd);
        Livewire::actingAs($itd)
            ->test(DocumentDetail::class, ['document' => $child1->uuid])
            ->set('documentNumberForm.document_number', '051.1/KKO/HC/MJG/I/2025')
            ->call('fillDocumentNumber')
            ->assertRedirect();
        Livewire::actingAs($itd)
            ->test(DocumentDetail::class, ['document' => $child2->uuid])
            ->set('documentNumberForm.document_number', '051.2/KKO/HC/MJG/I/2025')
            ->call('fillDocumentNumber')
            ->assertRedirect();

        $expected = [
            '051/KKO/HC/MJG/I/2025',
            '051.1/KKO/HC/MJG/I/2025',
            '051.2/KKO/HC/MJG/I/2025',
            '052/KKO/HC/MJG/II/2025',
        ];
        $component = $this->listing($diaz, ['doc_type' => 'DRAFTING_REVIEW']);
        $this->assertSame('DRAFTING_REVIEW', $component->viewData('filters')['selectedDocType']);
        $numbers = collect($component->viewData('agreements'))->pluck('document_number')
            ->filter(fn ($n) => in_array($n, $expected, true))
            ->values()->all();
        $this->assertSame($expected, $numbers);

        $this->get('/export?doc_type=DRAFTING_REVIEW')
            ->assertOk()
            ->assertSeeLivewire(ExportIndex::class);

        $export = Livewire::actingAs($diaz)
            ->withQueryParams(['doc_type' => 'DRAFTING_REVIEW'])
            ->test(ExportIndex::class);
        $this->assertSame('DRAFTING_REVIEW', $export->viewData('filters')['selectedDocType']);
        $texts = collect($export->viewData('dataset')['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))
            ->filter(fn ($text) => in_array($text, $expected, true))
            ->values()->all();
        $this->assertSame($expected, $texts);
    }
    public function test_sidebar_removes_process_links_and_drafting_review_supports_canceled_status(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $diaz = User::where('kode_singkatan', 'DIAZ')->firstOrFail();
        $component = $this->listing($diaz, []);
        $this->assertContains($component->viewData('filters')['selectedDept'], ['ALL', '']);

        Livewire::actingAs($diaz)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'DRAFTING_REVIEW')
            ->set('department', 'HC')
            ->set('company_name', 'Medquest Jaya Global')
            ->set('customer', 'PT Batal Sejahtera')
            ->set('product_description', 'Produk Batal')
            ->set('form_of_agreement', 'Perjanjian Kerjasama')
            ->set('status_proses', 'CANCELED')
            ->call('save')
            ->assertRedirect();
        $canceledDoc = Agreement::where('customer', 'PT Batal Sejahtera')->firstOrFail();
        $this->assertSame('CANCELED', $canceledDoc->status_proses);
        $this->assertSame('Medquest Jaya Global', $canceledDoc->company_name);

        $component = $this->listing($diaz, [
            'doc_type' => 'DRAFTING_REVIEW',
            'proses' => 'CANCELED',
            'company' => 'Medquest Jaya Global',
        ]);
        $filters = $component->viewData('filters');
        $this->assertSame('CANCELED', $filters['selectedProses']);
        $this->assertContains('Medquest Jaya Global', $filters['companyOptions']);
        $this->assertContains('Medquest Mitra Global', $filters['companyOptions']);
        $this->assertContains('Medquest Mitra Indonesia', $filters['companyOptions']);
        $row = collect($component->viewData('agreements'))->firstWhere('customer', 'PT Batal Sejahtera');
        $this->assertNotNull($row);
        $this->assertSame('row-canceled', $row['row_class']);
        $this->assertTrue($row['is_canceled']);

        $export = Livewire::actingAs($diaz)
            ->withQueryParams([
                'doc_type' => 'DRAFTING_REVIEW',
                'proses' => 'CANCELED',
                'company' => 'Medquest Jaya Global',
            ])
            ->test(ExportIndex::class);
        $dataset = $export->viewData('dataset');
        $hasDoc = collect($dataset['rows'] ?? [])->contains(function ($row) {
            $texts = collect($row['cells'] ?? [])->pluck('text');

            return $row['row_state'] === 'canceled'
                && $texts->contains(fn ($text) => str_contains((string) $text, 'PT Batal Sejahtera'));
        });
        $this->assertTrue($hasDoc && ($dataset['form_meta']['show_form_meta'] ?? false) === true);

        $exportOther = Livewire::actingAs($diaz)
            ->withQueryParams([
                'doc_type' => 'DRAFTING_REVIEW',
                'proses' => 'CANCELED',
                'company' => 'Medquest Mitra Global',
            ])
            ->test(ExportIndex::class);
        $datasetOther = $exportOther->viewData('dataset');
        $hasDocOther = collect($datasetOther['rows'] ?? [])->contains(function ($row) {
            return collect($row['cells'] ?? [])->pluck('text')
                ->contains(fn ($text) => str_contains((string) $text, 'PT Batal Sejahtera'));
        });
        $this->assertFalse($hasDocOther);
        $this->assertSame(false, $datasetOther['form_meta']['show_form_meta'] ?? false);

        $this->actingAs($itd);
        Livewire::actingAs($itd)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'COOPERATION')
            ->set('department', 'HC')
            ->set('customer', 'PT Non Drafting')
            ->set('product_description', 'Produk Non Drafting')
            ->set('expiry_date_na', true)
            ->set('status_proses', 'CANCELED')
            ->call('save')
            ->assertRedirect();
        $nonDraftDoc = Agreement::where('customer', 'PT Non Drafting')->firstOrFail();
        $this->assertSame('PENGAJUAN', $nonDraftDoc->status_proses);
        $component = $this->listing($itd, ['doc_type' => 'COOPERATION']);
        $this->assertSame('COOPERATION', $component->viewData('filters')['selectedDocType']);
        $this->assertTrue(collect($component->viewData('agreements'))->contains('customer', 'PT Non Drafting'));

        Livewire::actingAs($itd)
            ->test(DocumentDetail::class, ['document' => $canceledDoc->uuid])
            ->call('updateDraftingDates', [
                'requested_date' => '15/01/2022',
                'review_sent_1' => '19/01/2022',
                'review_received_1' => '25/01/2022',
                'review_sent_2' => "28/01/2022\n31/01/2022",
                'review_received_2' => '28/01/2022',
                'approval_print_date' => '02/02/2022',
            ])
            ->assertRedirect();
        $this->assertSame("2022-01-28\n2022-01-31", $canceledDoc->fresh()->review_sent_2);
        $component = $this->listing($itd, ['doc_type' => 'DRAFTING_REVIEW']);
        $row = collect($component->viewData('agreements'))->firstWhere('id', $canceledDoc->id);
        $this->assertNotNull($row);
        $this->assertSame("2022-01-28\n2022-01-31", $row['review_sent_2']);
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

        $this->actingAs($legacy)->get('/documents/'.$drafting->uuid)
            ->assertRedirect(route('documents.index'))
            ->assertDontSee('PT Drafting Viewer');
        $this->assertSame('error', session('toasts.0.category'));
        $this->assertStringContainsString('not found', (string) session('toasts.0.description'));
        $this->actingAs($legacy)->get('/documents/'.$drafting->uuid.'/edit')
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($legacy)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($legacy)
            ->test(DocumentEdit::class, ['document' => $drafting->uuid])
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($legacy)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('updateStatus', $drafting->uuid, ['status_proses' => 'BERJALAN'])
            ->assertForbidden();
        $this->assertSame('PENGAJUAN', $drafting->fresh()->status_proses);
    }

}
