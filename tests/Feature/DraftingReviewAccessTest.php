<?php

namespace Tests\Feature;

use App\Livewire\Drafting\Create as DraftingCreate;
use App\Livewire\Drafting\Index as DraftingIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Documents\Create as DocumentCreate;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Edit as DocumentEdit;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Export\Index as ExportIndex;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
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
            ->test(($query['doc_type'] ?? '') === 'DRAFTING_REVIEW' ? DraftingIndex::class : DocumentsIndex::class);
    }

    public function test_drafting_access_is_granted_by_the_drafting_role(): void
    {
        $user = User::where('kode_singkatan', 'DIAZ')->firstOrFail();
        $record = Agreement::create(['doc_type' => 'DRAFTING_REVIEW', 'department' => 'HC', 'customer' => 'PT Rahasia Draf', 'document_number' => '', 'product_description' => 'Produk', 'created_by_user_id' => $user->id, 'created_by_code' => $user->kode_singkatan, 'created_by_log' => 'DIAZ']);

        $user->syncRoles(['user']);
        $this->actingAs($user->fresh());
        $this->get('/drafting')->assertForbidden();
        $this->get('/drafting/create')->assertForbidden();
        $this->get('/dashboard')->assertSee('Tambah Dokumen')->assertDontSee('Tambah Draft');
        $this->get('/documents/'.$record->uuid)->assertDontSee('PT Rahasia Draf');

        $user->syncRoles(['drafting']);
        $this->actingAs($user->fresh());
        $this->get('/drafting')->assertOk()->assertSee('PT Rahasia Draf');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->assertTrue($user->fresh()->hasRole('drafting'));
        $this->get('/drafting/create')->assertOk();
        $this->get('/dashboard')->assertSee('Tambah Dokumen')->assertSee('Tambah Draft')->assertSee(route('drafting.create'));
        $this->get('/documents/'.$record->uuid)->assertOk()->assertSee('PT Rahasia Draf');
        $this->get('/documents')->assertOk()->assertDontSee('PT Rahasia Draf');
        $this->get('/documents?doc_type=DRAFTING_REVIEW')->assertRedirect(route('drafting.index'));
    }

    public function test_a_document_made_from_a_log_draft_links_and_closes_it(): void
    {
        $admin = User::where('kode_singkatan', 'FJR')->firstOrFail();
        $draft = Agreement::create(['doc_type' => 'DRAFTING_REVIEW', 'created_by_user_id' => $admin->id, 'created_by_code' => 'FJR', 'created_by_log' => 'FJR', 'department' => 'HC', 'company_name' => 'Medquest Jaya Global', 'document_title' => 'Perjanjian Sewa', 'customer' => 'PT Draf', 'document_number' => '', 'product_description' => 'Produk draf', 'status_proses' => 'BERJALAN']);
        Agreement::create(['doc_type' => 'DRAFTING_REVIEW', 'created_by_user_id' => $admin->id, 'created_by_code' => 'FJR', 'created_by_log' => 'FJR', 'department' => 'HC', 'customer' => 'PT Batal', 'document_number' => '', 'product_description' => 'Batal', 'status_proses' => 'CANCELED']);

        $form = Livewire::actingAs($admin)->test(DocumentCreate::class);
        $this->assertSame([$draft->id], array_keys($form->get('draftOptions')));

        $form->set('drafting_review_id', (string) $draft->id)
            ->assertSet('customer', 'PT Draf')
            ->assertSet('company_name', 'Medquest Jaya Global')
            ->assertSet('department', 'HC')
            ->set('customer', 'PT Final')
            ->set('document_number', 'DOC/1')
            ->set('expiry_date_na', true)
            ->call('save')
            ->assertHasNoErrors();

        $document = Agreement::where('document_number', 'DOC/1')->where('doc_type', '!=', 'DRAFTING_REVIEW')->firstOrFail();
        $draft->refresh();
        $this->assertSame($draft->id, $document->drafting_review_id);
        $this->assertSame(['SELESAI', 'DOC/1', 'PT Draf'], [$draft->status_proses, $draft->document_number, $draft->customer]);
        $this->assertTrue($draft->histories()->where('aksi', 'USED_BY_DOCUMENT')->exists());
        $this->assertSame([], Livewire::actingAs($admin)->test(DocumentCreate::class)->get('draftOptions'));

        // A used draft is refused even when submitted directly.
        $input = ['doc_type' => 'COOPERATION', 'drafting_review_id' => $draft->id, 'expiry_date_na' => '1'];
        $this->assertThrows(
            fn () => app(\App\Actions\Agreements\CreateAgreement::class)->execute($input, $admin),
            \Illuminate\Validation\ValidationException::class,
        );

        $this->actingAs($admin);
        $this->get('/drafting')->assertSee('Dipakai di dokumen')->assertSee(route('documents.show', ['document' => $document->uuid]));
        $this->get('/documents/'.$draft->uuid)->assertSee('Dipakai di dokumen')->assertSee('DOC/1');
        $this->get('/documents/'.$document->uuid)->assertSee('Dibuat dari log draft');

        $plain = User::where('kode_singkatan', 'DIAZ')->firstOrFail();
        $plain->syncRoles(['user']);
        $this->assertSame([], Livewire::actingAs($plain->fresh())->test(DocumentCreate::class)->get('draftOptions'));
        $this->actingAs($plain->fresh())->get('/documents/'.$document->uuid)->assertDontSee('Dibuat dari log draft');
    }

    public function test_a_log_draft_keeps_its_own_number(): void
    {
        $admin = User::where('kode_singkatan', 'FJR')->firstOrFail();
        $draft = Agreement::create(['doc_type' => 'DRAFTING_REVIEW', 'created_by_user_id' => $admin->id, 'created_by_code' => 'FJR', 'created_by_log' => 'FJR', 'department' => 'HC', 'customer' => 'PT Draf', 'document_number' => 'DR/7', 'product_description' => 'Produk']);

        app(\App\Actions\Agreements\CreateAgreement::class)->execute(['doc_type' => 'COOPERATION', 'drafting_review_id' => $draft->id, 'document_number' => 'DOC/2'], $admin);

        $this->assertSame('DR/7', $draft->fresh()->document_number);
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
        $this->get('/drafting/create')
            ->assertOk()
            ->assertSeeLivewire(DraftingCreate::class);
        Livewire::actingAs($diaz)
            ->test(DocumentCreate::class)
            ->assertSet('allowedDocTypes', fn ($types) => ! collect($types)->contains('DRAFTING_REVIEW')
                && collect($types)->contains('COOPERATION')
                && collect($types)->contains('COMPANY')
                && collect($types)->contains('PRINCIPAL'));

        $this->post('/profile', [
            'nama_lengkap' => $diaz->nama_lengkap,
            'kode_singkatan' => 'DIAZ',
            'current_password' => 'medquest123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect();

        $this->post('/logout')->assertRedirect(route('login'));
        Livewire::test(Login::class)
            ->set('identitas', 'DIAZ')
            ->set('password', 'newpass123')
            ->call('login');
        $this->assertAuthenticatedAs($diaz->fresh());

        $this->get('/settings/users')->assertRedirect(route('documents.index'));

        $this->assertDatabaseMissing('users', ['kode_singkatan' => 'DIAS']);
    }

    public function test_superadmin_can_create_and_view_drafting_review(): void
    {
        $itd = User::where('kode_singkatan', 'ITD')->firstOrFail();
        $this->actingAs($itd);

        $this->get('/drafting/create')
            ->assertOk()
            ->assertSeeLivewire(DraftingCreate::class);
        Livewire::actingAs($itd)
            ->test(DraftingCreate::class)
            ->assertSet('allowedDocTypes', ['DRAFTING_REVIEW']);

        Livewire::actingAs($itd)
            ->test(DraftingCreate::class)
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
                ->test(DraftingCreate::class)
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
            ->test(DraftingCreate::class)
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
        $this->assertSame('row-active', $row['row_class']);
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
        $this->assertStringContainsString('tidak ditemukan', (string) session('toasts.0.description'));
        $this->actingAs($legacy)->get('/documents/'.$drafting->uuid.'/edit')
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($legacy)
            ->test(DocumentDetail::class, ['document' => $drafting->uuid])
            ->assertRedirect(route('documents.index'));
        Livewire::actingAs($legacy)
            ->test(DocumentEdit::class, ['document' => $drafting->uuid])
            ->assertRedirect(route('documents.index'));
    }
}
