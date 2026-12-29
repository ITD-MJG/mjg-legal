<?php

namespace Tests\Feature;

use App\Livewire\Drafting\Create as DraftingCreate;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Documents\Create as DocumentCreate;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Edit as DocumentEdit;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class AgreementRoutesTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = []): User
    {
        self::$seq++;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Route User '.self::$seq,
            'kode_singkatan' => 'RT'.self::$seq,
            'email' => 'route'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function agreement(User $creator, array $overrides = []): Agreement
    {
        return Agreement::create(array_merge([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 700 + self::$seq,
            'department' => 'MHO',
            'document_number' => 'DOC-'.self::$seq,
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => strtoupper($creator->kode_singkatan),
            'created_by_log' => strtoupper($creator->kode_singkatan).', 01 JAN 2026',
        ], $overrides));
    }

    private function lastToast(): array
    {
        $toasts = session('toasts', []);

        return is_array($toasts) && $toasts !== [] ? (array) end($toasts) : [];
    }

    private function listingRedirectUrl(string $routeName, array $overrides = []): string
    {
        return route($routeName, array_merge([
            'dept' => 'ALL',
            'company' => 'ALL',
            'status' => 'all',
            'doc_type' => 'ALL',
            'proses' => 'ALL',
            'sort' => 'default',
            'dir' => 'asc',
            'p' => 1,
        ], $overrides));
    }

    public function test_guest_is_redirected_and_dashboard_renders_livewire_component(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/documents')->assertRedirect(route('login'));

        $admin = $this->user('admin');
        $this->agreement($admin, ['customer' => 'Dashboard Customer']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSeeLivewire(DashboardIndex::class)
            ->assertSee('Selamat Datang di '.config('app.name').'!')
            ->assertSee('Selamat datang di Dasbor Monitoring Sistem Arsip Legal')
            ->assertSee('Filter berdasarkan kedaluwarsa')
            ->assertSee('Aman')
            ->assertSee('Mendesak')
            ->assertSee('Kedaluwarsa')
            ->assertSee('Dashboard Customer')
            ->assertSee('Filter')
            ->assertDontSee('Perbarui status proses')
            ->assertSee('Tambah catatan')
            ->assertSee('Perbarui tanggal draf')
            ->assertSee('Isi nomor dokumen')
            ->assertSee('Tambah departemen')
            ->assertDontSee('+ Tambah Dokumen')
            ->assertDontSee('+ Tambah departemen');

        Livewire::actingAs($admin)
            ->test(DashboardIndex::class)
            ->assertSet('dept', 'ALL')
            ->assertSet('company', 'ALL')
            ->assertSet('status', 'all')
            ->assertSet('doc_type', 'ALL')
            ->assertSet('proses', 'ALL')
            ->assertSet('date_field', '')
            ->assertSet('date_from', '')
            ->assertSet('date_to', '')
            ->assertSet('q', '')
            ->assertSet('sort', 'default')
            ->assertSet('dir', 'asc')
            ->assertSet('pending_docno', '')
            ->assertSet('perPage', 10)
            ->assertSet('page', 1);
    }

    public function test_documents_index_renders_livewire_with_stats_buttons_and_gated_actions(): void
    {
        $admin = $this->user('admin');
        $this->agreement($admin, ['customer' => 'Documents Customer']);

        $this->actingAs($admin)->get('/documents')
            ->assertOk()
            ->assertSeeLivewire(DocumentsIndex::class)
            ->assertSee('Dokumen')
            ->assertSee('+ Tambah Dokumen')
            ->assertDontSee('+ Tambah departemen')
            ->assertSee('Total dokumen')
            ->assertSee('Aman')
            ->assertSee('Tenggat')
            ->assertSee('Mendesak')
            ->assertSee('Kedaluwarsa')
            ->assertSee('Documents Customer')
            ->assertDontSee('Semua Pengajuan')
            ->assertSee('Filter')
            ->assertDontSee('Perbarui status proses')
            ->assertSee('Tambah catatan')
            ->assertSee('Perbarui tanggal draf')
            ->assertSee('Isi nomor dokumen')
            ->assertSee('Tambah departemen');

        $legacy = $this->user('user');
        $this->actingAs($legacy)->get('/documents')
            ->assertOk()
            ->assertSeeLivewire(DocumentsIndex::class)
            ->assertSee('+ Tambah Dokumen')
            ->assertDontSee('+ Tambah departemen');
    }

    public function test_documents_resource_routes_render_crud_pages(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);

        $this->actingAs($admin)->get('/documents/create')
            ->assertOk()
            ->assertSeeLivewire(DocumentCreate::class)
            ->assertSee('Tambah Dokumen');

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->assertSet('doc_type', 'COOPERATION')
            ->assertSet('department', 'MHO')
            ->assertSet('tanggal_input', now()->format('d/m/Y'))
            ->assertSet('serial_number', 'N/A')
            ->assertSet('effective_date', now()->format('d/m/Y'))
            ->assertSee('Informasi dokumen');

        $this->actingAs($admin)->get('/documents/'.$agreement->uuid)
            ->assertOk()
            ->assertSeeLivewire(DocumentDetail::class)
            ->assertSee($agreement->document_number)
            ->assertSee('Informasi dokumen')
            ->assertSee('Masa berlaku & catatan')
            ->assertSee('Riwayat');

        $detail = Livewire::actingAs($admin)->test(DocumentDetail::class, ['document' => $agreement->uuid]);
        $this->assertSame($agreement->id, $detail->viewData('id'));
        $this->assertNotNull($detail->viewData('histories'));
        $this->assertNotNull($detail->viewData('expInfo'));

        $this->actingAs($admin)->get('/documents/'.$agreement->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(DocumentEdit::class)
            ->assertSee('Ubah Dokumen');

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->assertSet('doc_type', 'COOPERATION')
            ->assertSet('department', 'MHO')
            ->assertSet('document_number', $agreement->document_number)
            ->assertSee('Simpan perubahan');
    }

    public function test_static_document_type_routes_still_resolve_before_dynamic_document_routes(): void
    {
        $custom = DocumentType::create(['code' => 'ROUTE_TEST_TYPE', 'title' => 'Route Test Type', 'is_active' => true]);

        $index = Route::getRoutes()->match(Request::create('/documents/types', 'GET'));
        $create = Route::getRoutes()->match(Request::create('/documents/types/create', 'GET'));
        $edit = Route::getRoutes()->match(Request::create('/documents/types/'.$custom->uuid.'/edit', 'GET'));

        $this->assertSame('documents.types.index', $index->getName());
        $this->assertSame('documents.types.create', $create->getName());
        $this->assertSame('documents.types.edit', $edit->getName());

        $routeNames = array_keys(Route::getRoutes()->getRoutesByName());
        $this->assertLessThan(
            array_search('documents.show', $routeNames, true),
            array_search('documents.types.index', $routeNames, true)
        );
    }

    public function test_canonical_agreement_endpoints_work_for_start_to_finish(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'COOPERATION')
            ->set('department', 'MHO')
            ->set('no_urut_dokumen', 731)
            ->set('document_number', 'NEW-001')
            ->set('customer', 'New Customer')
            ->set('product_description', 'New Product')
            ->set('expiry_date_na', true)
            ->set('status_proses', 'PENGAJUAN')
            ->set('note', '')
            ->set('tanggal_input', '15/01/2026')
            ->call('save')
            ->assertRedirect('/documents?dept=MHO&doc_type=COOPERATION');
        $this->assertDatabaseHas('agreements', ['document_number' => 'NEW-001', 'customer' => 'New Customer']);
        $agreement = Agreement::where('document_number', 'NEW-001')->firstOrFail();
        $this->assertSame('CREATE', AgreementHistory::where('agreement_id', $agreement->id)->first()->aksi);

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->set('department', 'MHO')
            ->set('document_number', 'NEW-001')
            ->set('customer', 'Updated Customer')
            ->set('product_description', 'Updated Product')
            ->set('status_proses', 'BERJALAN')
            ->set('note', 'Note')
            ->set('created_by_log', 'RT1, 15 JAN 2026')
            ->call('save')
            ->assertRedirect('/documents?dept=MHO&doc_type=COOPERATION');
        $this->assertSame('Updated Customer', $agreement->fresh()->customer);

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->set('status_proses', 'SELESAI')
            ->set('tanggal_selesai', '20/03/2026')
            ->call('save')
            ->assertHasNoErrors();
        $fresh = $agreement->fresh();
        $this->assertSame('SELESAI', $fresh->status_proses);
        $this->assertSame('2026-03-20', $fresh->tanggal_selesai);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->set('noteForm.catatan_baru', 'Follow up note')
            ->set('noteForm.tanggal_input', '21/03/2026')
            ->call('storeNote')
            ->assertRedirect(route('documents.show', ['document' => $agreement->uuid]));
        $this->assertStringContainsString('Follow up note', $agreement->fresh()->note);

        $file = UploadedFile::fake()->create('signed.pdf', 10, 'application/pdf');
        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->set('file_dokumen', $file)
            ->call('storeFile')
            ->assertRedirect(route('documents.show', ['document' => $agreement->uuid]));
        $this->assertNotNull($agreement->fresh()->file_attachment);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->call('bulkDelete', [$agreement->id])
            ->assertRedirect(route('documents.index'));
        $this->assertDatabaseMissing('agreements', ['id' => $agreement->id]);
    }

    public function test_drafting_routes_guard_doc_number_and_update_dates(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(DraftingCreate::class)
            ->set('doc_type', 'DRAFTING_REVIEW')
            ->set('department', 'MBB')
            ->set('customer', 'PT Saba')
            ->set('product_description', 'HISCL 5000')
            ->set('form_of_agreement', 'KSO')
            ->set('review_sent_1', ['10/01/2026', '12/01/2026'])
            ->call('addReviewDate', 'review_received_1')
            ->set('review_received_1.0', '15/01/2026')
            ->set('review_received_1.1', '99/99/2026')
            ->call('removeReviewDate', 'review_received_1', 1)
            ->set('status_proses', 'PENGAJUAN')
            ->call('save')
            ->assertRedirect('/drafting?dept=MBB');
        $agreement = Agreement::where('doc_type', 'DRAFTING_REVIEW')->firstOrFail();
        $this->assertSame("2026-01-10\n2026-01-12", $agreement->review_sent_1);
        $this->assertSame('2026-01-15', $agreement->review_received_1);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->set('documentNumberForm.document_number', '051.1')
            ->call('fillDocumentNumber')
            ->assertRedirect(route('documents.show', ['document' => $agreement->uuid]));
        $this->assertSame('051.1', $agreement->fresh()->document_number);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->call('updateDraftingDates', [
                'requested_date' => '02/01/2022',
                'review_sent_1' => '10/01/2022',
                'review_received_1' => '20/01/2022',
                'review_received_2_na' => '1',
            ])
            ->assertRedirect(route('documents.show', ['document' => $agreement->uuid]));
        $this->assertSame('2022-01-02', $agreement->fresh()->requested_date);
        $this->assertSame('N/A', $agreement->fresh()->review_received_2);

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->assertSet('review_sent_1', ['10/01/2022'])
            ->set('review_sent_1.1', '12/01/2022')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame("2022-01-10\n2022-01-12", $agreement->fresh()->review_sent_1);

        Livewire::actingAs($admin)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->call('addDepartment', ['kode_dept' => 'NEWD', 'nama_dept' => 'New Division'])
            ->assertRedirect('/documents?dept=NEWD');
        $this->assertDatabaseHas('departments', ['kode_dept' => 'NEWD']);
    }

    public function test_removed_agreement_and_legacy_routes_are_gone_and_canonical_routes_remain(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);

        foreach ([
            'agreements.index', 'agreements.store', 'agreements.create', 'agreements.edit',
            'agreements.update', 'agreements.detail', 'agreements.upload', 'agreements.destroy',
            'agreements.bulk-delete', 'agreements.status.update', 'agreements.notes.store',
            'agreements.drafting-dates.update', 'agreements.document-number.update', 'agreements.file.store',
        ] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        foreach ([
            'documents.store', 'documents.update', 'documents.destroy', 'documents.bulk-delete',
            'documents.status.update', 'documents.notes.store', 'documents.drafting-dates.update',
            'documents.document-number.update', 'documents.file.store', 'departments.store',
        ] as $removed) {
            $this->assertFalse(Route::has($removed), "Route {$removed} should be removed.");
        }

        foreach ([
            'dashboard.index', 'documents.index', 'documents.create',
            'documents.edit', 'documents.show',
            'documents.types.index', 'documents.types.create', 'documents.types.edit',
        ] as $kept) {
            $this->assertTrue(Route::has($kept), "Route {$kept} should exist.");
        }

        $this->actingAs($admin)->post('/documents', [])->assertStatus(405);
        $this->actingAs($admin)->patch('/documents/'.$agreement->id, [])->assertStatus(405);
        $this->actingAs($admin)->delete('/documents/'.$agreement->id)->assertStatus(405);
        $this->actingAs($admin)->post('/documents/'.$agreement->id.'/status', [])->assertNotFound();

        $this->actingAs($admin)->get('/agreements')->assertNotFound();
        $this->actingAs($admin)->get('/create')->assertNotFound();
        $this->actingAs($admin)->get('/edit/'.$agreement->id)->assertNotFound();
        $this->actingAs($admin)->get('/detail/'.$agreement->id)->assertNotFound();
        $this->actingAs($admin)->post('/agreements', [])->assertNotFound();
        $this->actingAs($admin)->delete('/agreements/'.$agreement->id)->assertNotFound();
        $this->actingAs($admin)->get('/create')->assertNotFound();
        $this->actingAs($admin)->post('/create', [])->assertNotFound();
        $this->actingAs($admin)->post('/edit/'.$agreement->id, [])->assertNotFound();
        $this->actingAs($admin)->post('/detail/'.$agreement->id.'/upload', [])->assertNotFound();
    }

    public function test_listing_query_state_round_trips_and_filter_changes_reset_page(): void
    {
        $admin = $this->user('admin');
        $this->agreement($admin, [
            'no_urut_dokumen' => 1,
            'department' => 'MHO',
            'doc_type' => 'COOPERATION',
            'document_number' => 'DOC-ALPHA',
            'customer' => 'Alpha Customer',
        ]);
        $this->agreement($admin, [
            'no_urut_dokumen' => 2,
            'department' => 'MBB',
            'doc_type' => 'COMPANY',
            'document_number' => 'DOC-BETA',
            'customer' => 'Beta Customer',
        ]);

        $documents = Livewire::actingAs($admin)
            ->withQueryParams(['dept' => 'MHO', 'sort' => 'document_number', 'dir' => 'desc'])
            ->test(DocumentsIndex::class)
            ->assertSet('dept', 'MHO')
            ->assertSet('sort', 'document_number')
            ->assertSet('dir', 'desc')
            ->assertSee('Alpha Customer')
            ->assertDontSee('Beta Customer');

        $documents->set('page', 2)->assertSet('page', 2);
        $documents->set('dept', 'MBB')
            ->assertSet('page', 1)
            ->assertSet('dept', 'MBB')
            ->assertSee('Beta Customer')
            ->assertDontSee('Alpha Customer');

        $documents->set('q', 'alpha')
            ->set('proses', 'BERJALAN')
            ->set('date_from', '01/01/2026')
            ->set('pending_docno', '1')
            ->call('resetFilters')
            ->assertSet('dept', 'ALL')
            ->assertSet('company', 'ALL')
            ->assertSet('status', 'all')
            ->assertSet('doc_type', 'ALL')
            ->assertSet('proses', 'ALL')
            ->assertSet('date_field', '')
            ->assertSet('date_from', '')
            ->assertSet('date_to', '')
            ->assertSet('q', '')
            ->assertSet('sort', 'default')
            ->assertSet('dir', 'asc')
            ->assertSet('pending_docno', '')
            ->assertSet('page', 1);

        Livewire::actingAs($admin)
            ->withQueryParams(['dept' => 'MHO', 'p' => 1])
            ->test(DashboardIndex::class)
            ->assertSet('dept', 'MHO')
            ->assertSet('page', 1);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->assertSet('dept', 'ALL')
            ->assertSet('page', 1);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DashboardIndex::class)
            ->call('sortBy', 'document_number')
            ->assertSet('sort', 'document_number')
            ->assertSet('dir', 'asc')
            ->call('sortBy', 'document_number')
            ->assertSet('dir', 'desc')
            ->set('page', 3)
            ->call('setProses', 'BERJALAN')
            ->assertSet('proses', 'BERJALAN')
            ->assertSet('page', 1)
            ->call('setProses', 'INVALID')
            ->assertSet('proses', 'ALL');
    }

    public function test_listing_filters_show_custom_active_types_and_enforce_access(): void
    {
        $admin = $this->user('admin');
        $legacy = $this->user('user');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->agreement($admin, ['doc_type' => 'LICENSE', 'document_number' => 'DOC-LIC', 'customer' => 'License Customer']);
        $this->agreement($admin, ['doc_type' => 'COOPERATION', 'document_number' => 'DOC-COOP', 'customer' => 'Coop Customer']);

        $adminComponent = Livewire::actingAs($admin)
            ->withQueryParams(['doc_type' => 'LICENSE'])
            ->test(DocumentsIndex::class)
            ->assertSet('doc_type', 'LICENSE')
            ->assertSee('LICENSE')
            ->assertSee('License Agreement')
            ->assertSee('License Customer')
            ->assertDontSee('Coop Customer')
            ->assertDontSee('RETIRED')
            ->assertDontSee('Retired Agreement');

        Livewire::actingAs($legacy)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->assertDontSeeHtml('value="DRAFTING_REVIEW"')
            ->assertSeeHtml('value="LICENSE"');

        Livewire::actingAs($admin)
            ->withQueryParams([
                'dept' => 'MHO',
                'company' => 'Medquest Jaya Global',
                'status' => 'safe',
                'date_field' => 'expiry_date',
                'date_from' => '01/01/2026',
                'date_to' => '31/12/2026',
                'q' => 'License',
                'pending_docno' => '1',
            ])
            ->test(DashboardIndex::class)
            ->assertSet('dept', 'MHO')
            ->assertSet('company', 'Medquest Jaya Global')
            ->assertSet('status', 'safe')
            ->assertSet('date_field', 'expiry_date')
            ->assertSet('date_from', '01/01/2026')
            ->assertSet('date_to', '31/12/2026')
            ->assertSet('q', 'License')
            ->assertSet('pending_docno', '1');
    }

    public function test_listing_actions_work_through_livewire_with_toasts(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin, [
            'document_number' => 'DOC-ACT-1',
            'customer' => 'Action Customer',
            'created_by_user_id' => $admin->id,
            'created_by_code' => strtoupper($admin->kode_singkatan),
        ]);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('storeNote', $agreement->uuid, [
                'catatan_baru' => 'Listing note',
                'tanggal_input' => '20/03/2026',
            ])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertStringContainsString('Listing note', $agreement->fresh()->note);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DashboardIndex::class)
            ->call('storeNote', $agreement->uuid, [
                'catatan_baru' => 'Follow up via Livewire',
                'tanggal_input' => '21/03/2026',
            ])
            ->assertRedirect($this->listingRedirectUrl('dashboard.index'));
        $this->assertStringContainsString('Follow up via Livewire', $agreement->fresh()->note);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('storeNote', $agreement->uuid, [
                'catatan_baru' => 'Bad expiry',
                'new_expiry_date' => '31/02/2026',
            ])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('error', ($this->lastToast()['category'] ?? null));
        $this->assertStringContainsString('Format tanggal kedaluwarsa baru tidak valid', (string) ($this->lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('storeNote', $agreement->uuid, ['catatan_baru' => ''])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertNotSame('success', ($this->lastToast()['category'] ?? null));

        $drafting = $this->agreement($admin, [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'document_number' => '051',
            'customer' => 'Drafting Action Customer',
            'created_by_user_id' => $admin->id,
            'created_by_code' => strtoupper($admin->kode_singkatan),
        ]);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('updateDraftingDates', $drafting->uuid, [
                'requested_date' => '02/01/2022',
                'review_sent_1' => '10/01/2022',
                'review_received_1' => '20/01/2022',
                'review_received_2_na' => '1',
            ])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('2022-01-02', $drafting->fresh()->requested_date);
        $this->assertSame('N/A', $drafting->fresh()->review_received_2);

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('updateDraftingDates', $drafting->uuid, ['requested_date' => '31/02/2026'])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('error', ($this->lastToast()['category'] ?? null));
        $this->assertStringContainsString('Format tanggal Review / Persetujuan / Arsip tidak valid', (string) ($this->lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('fillDocumentNumber', $drafting->uuid, '051.1')
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('051.1', $drafting->fresh()->document_number);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('fillDocumentNumber', $drafting->uuid, '')
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('error', ($this->lastToast()['category'] ?? null));
        $this->assertStringContainsString('Masukkan nomor dokumen yang valid.', (string) ($this->lastToast()['description'] ?? ''));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('addDepartment', ['kode_dept' => 'NEWD', 'nama_dept' => 'New Division'])
            ->assertRedirect(route('documents.index', ['dept' => 'NEWD']));
        $this->assertDatabaseHas('departments', ['kode_dept' => 'NEWD']);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DocumentsIndex::class)
            ->call('deleteAgreement', $drafting->uuid)
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertDatabaseMissing('agreements', ['id' => $drafting->id]);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));

        Livewire::actingAs($admin)
            ->withQueryParams([])
            ->test(DashboardIndex::class)
            ->call('bulkDelete', [$agreement->id])
            ->assertRedirect($this->listingRedirectUrl('dashboard.index'));
        $this->assertDatabaseMissing('agreements', ['id' => $agreement->id]);
        $this->assertSame('success', ($this->lastToast()['category'] ?? null));
    }

    public function test_listing_actions_preserve_active_query_state_in_redirects(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin, [
            'department' => 'MHO',
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'document_number' => 'DOC-STATE-1',
            'customer' => 'Action Customer',
            'created_by_user_id' => $admin->id,
            'created_by_code' => strtoupper($admin->kode_singkatan),
        ]);

        $query = [
            'dept' => 'MHO',
            'company' => 'Medquest Jaya Global',
            'status' => 'safe',
            'doc_type' => 'COOPERATION',
            'proses' => 'PENGAJUAN',
            'date_field' => 'expiry_date',
            'date_from' => '01/01/2026',
            'date_to' => '31/12/2026',
            'q' => 'Action',
            'sort' => 'document_number',
            'dir' => 'desc',
            'pending_docno' => '1',
            'p' => 3,
        ];

        Livewire::actingAs($admin)
            ->withQueryParams($query)
            ->test(DocumentsIndex::class)
            ->assertSet('dept', 'MHO')
            ->assertSet('page', 3)
            ->call('storeNote', $agreement->uuid, [
                'catatan_baru' => 'Listing note',
                'tanggal_input' => '20/03/2026',
            ])
            ->assertRedirect(route('documents.index', $query));

        Livewire::actingAs($admin)
            ->withQueryParams($query)
            ->test(DashboardIndex::class)
            ->call('bulkDelete', [$agreement->id])
            ->assertRedirect(route('dashboard.index', $query));
    }

    public function test_modal_form_state_changes_do_not_reset_page_but_listing_changes_do(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->withQueryParams(['p' => 3, 'dept' => 'MHO'])
            ->test(DocumentsIndex::class)
            ->assertSet('page', 3)
            ->set('noteForm.catatan_baru', 'A note')
            ->assertSet('page', 3)
            ->set('draftingForm.review_sent_1', ['10/01/2022'])
            ->assertSet('page', 3)
            ->set('draftingNa.review_received_2', true)
            ->assertSet('page', 3)
            ->set('documentNumberForm.document_number', '051.1')
            ->assertSet('page', 3)
            ->set('departmentForm.kode_dept', 'NEWD')
            ->assertSet('page', 3)
            ->set('perPage', 25)
            ->assertSet('page', 1)
            ->set('page', 3)
            ->set('sort', 'document_number')
            ->assertSet('page', 1);
    }

    public function test_out_of_scope_legacy_user_cannot_mutate_or_delete(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin, ['department' => 'LAC', 'doc_type' => 'DRAFTING_REVIEW']);
        $legacy = $this->user('user', [
            'departemen_default' => 'MHO',
        ]);

        $this->actingAs($legacy)
            ->get('/documents/'.$agreement->uuid)
            ->assertRedirect(route('documents.index'));
        $this->assertSame('Data dokumen tidak ditemukan.', $this->lastToast()['description'] ?? null);

        Livewire::actingAs($legacy)
            ->test(DocumentDetail::class, ['document' => $agreement->uuid])
            ->assertRedirect(route('documents.index'));
        $this->assertSame('N/A', $agreement->fresh()->note);
        $this->assertDatabaseHas('agreements', ['id' => $agreement->id]);
    }

    public function test_custom_active_document_types_appear_in_create_form_and_detail_exposes_db_type_label(): void
    {
        $admin = $this->user('admin');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->actingAs($admin)->get('/documents/create?doc_type=LICENSE')
            ->assertOk()
            ->assertSeeLivewire(DocumentCreate::class)
            ->assertSee('License Agreement')
            ->assertDontSee('Retired Agreement');

        Livewire::actingAs($admin)
            ->withQueryParams(['doc_type' => 'LICENSE'])
            ->test(DocumentCreate::class)
            ->assertSet('doc_type', 'LICENSE')
            ->assertSet('allowedDocTypes', fn ($types) => collect($types)->contains('LICENSE')
                && ! collect($types)->contains('RETIRED'))
            ->assertSet('nextNums.LICENSE', 1)
            ->assertSee('License Agreement')
            ->assertDontSee('Retired Agreement');

        $agreement = $this->agreement($admin, ['doc_type' => 'LICENSE']);
        $detail = Livewire::actingAs($admin)->test(DocumentDetail::class, ['document' => $agreement->uuid]);
        $this->assertSame('License Agreement', $detail->viewData('typeLabel'));
        $detail->assertSee('License Agreement');

        $this->actingAs($admin)->get('/documents/'.$agreement->uuid)
            ->assertOk()
            ->assertSeeLivewire(DocumentDetail::class)
            ->assertSee('License Agreement')
            ->assertSeeHtml('data-variant="secondary"');

        $this->actingAs($admin)->get('/documents/'.$agreement->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(DocumentEdit::class)
            ->assertSee('License Agreement');

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->assertSet('typeLabel', 'License Agreement');
    }

    public function test_custom_active_type_creation_uses_standard_workflow_and_shows_badge(): void
    {
        $admin = $this->user('admin');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'LICENSE')
            ->set('department', 'MHO')
            ->set('no_urut_dokumen', 901)
            ->set('document_number', 'LIC-001')
            ->set('customer', 'License Customer')
            ->set('product_description', 'License Product')
            ->set('effective_date', '01/01/2026')
            ->set('expiry_date', '31/12/2026')
            ->set('status_proses', 'CANCELED')
            ->call('save')
            ->assertRedirect('/documents?dept=MHO&doc_type=LICENSE');

        $agreement = Agreement::where('document_number', 'LIC-001')->firstOrFail();
        $this->assertSame('LICENSE', $agreement->doc_type);
        $this->assertSame('BERJALAN', $agreement->status_proses);

        $this->actingAs($admin)->get('/documents/'.$agreement->uuid)
            ->assertOk()
            ->assertSee('License Agreement')
            ->assertSeeHtml('data-variant="secondary"');

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $agreement->uuid])
            ->assertSet('typeLabel', 'License Agreement')
            ->assertSee('License Agreement');
    }

    public function test_company_principal_and_drafting_workflows_remain_enforced_via_livewire_forms(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'COMPANY')
            ->set('department', 'LAC')
            ->set('no_urut_dokumen', 902)
            ->set('document_title', '')
            ->call('save')
            ->assertHasErrors('company');
        $this->assertDatabaseMissing('agreements', ['doc_type' => 'COMPANY', 'document_number' => 'N/A', 'no_urut_dokumen' => 902]);

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'COMPANY')
            ->set('department', 'LAC')
            ->set('no_urut_dokumen', 902)
            ->set('document_title', 'Deed of Appointment')
            ->set('effective_date_na', true)
            ->set('expiry_date_na', true)
            ->set('status_proses', 'CANCELED')
            ->call('save')
            ->assertRedirect('/documents?dept=LAC&doc_type=COMPANY');
        $company = Agreement::where('no_urut_dokumen', 902)->where('doc_type', 'COMPANY')->firstOrFail();
        $this->assertSame('PENGAJUAN', $company->status_proses);
        $this->assertSame('Original Company Document', $company->customer);
        $this->assertSame((string) $admin->id, $company->issued_by);
        $this->assertSame('Deed of Appointment', $company->product_description);

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'PRINCIPAL')
            ->set('department', 'LAC')
            ->set('no_urut_dokumen', 903)
            ->set('document_title', 'Principal Agreement')
            ->set('principal_name', '')
            ->call('save')
            ->assertHasErrors('principal');

        Livewire::actingAs($admin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'PRINCIPAL')
            ->set('department', 'LAC')
            ->set('no_urut_dokumen', 903)
            ->set('document_title', 'Principal Agreement')
            ->set('principal_name', 'PT Principal')
            ->set('effective_date_na', true)
            ->set('expiry_date_na', true)
            ->call('save')
            ->assertRedirect('/documents?dept=LAC&doc_type=PRINCIPAL');
        $principal = Agreement::where('no_urut_dokumen', 903)->where('doc_type', 'PRINCIPAL')->firstOrFail();
        $this->assertSame('PT Principal', $principal->customer);
        $this->assertSame('Principal Agreement', $principal->product_description);

        Livewire::actingAs($admin)
            ->test(DraftingCreate::class)
            ->set('doc_type', 'DRAFTING_REVIEW')
            ->set('department', 'MBB')
            ->set('no_urut_dokumen', 904)
            ->set('customer', '')
            ->set('product_description', '')
            ->call('save')
            ->assertHasErrors('drafting');

        Livewire::actingAs($admin)
            ->test(DraftingCreate::class)
            ->set('doc_type', 'DRAFTING_REVIEW')
            ->set('department', 'MBB')
            ->set('no_urut_dokumen', 904)
            ->set('customer', 'PT Drafting')
            ->set('product_description', 'Drafting Product')
            ->set('form_of_agreement', 'KSO')
            ->set('status_proses', 'CANCELED')
            ->call('save')
            ->assertRedirect('/drafting?dept=MBB');
        $drafting = Agreement::where('no_urut_dokumen', 904)->where('doc_type', 'DRAFTING_REVIEW')->firstOrFail();
        $this->assertSame('CANCELED', $drafting->status_proses);

        Livewire::actingAs($admin)
            ->test(DocumentEdit::class, ['document' => $drafting->uuid])
            ->set('status_proses', 'BERJALAN')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('BERJALAN', $drafting->fresh()->status_proses);
    }

    public function test_non_default_per_page_is_preserved_in_listing_redirects_and_page_urls(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin, [
            'document_number' => 'DOC-PER-PAGE',
            'customer' => 'Per Page Customer',
            'created_by_user_id' => $admin->id,
            'created_by_code' => strtoupper($admin->kode_singkatan),
        ]);

        $component = Livewire::actingAs($admin)
            ->withQueryParams(['perPage' => 25, 'p' => 2, 'dept' => 'MHO'])
            ->test(DocumentsIndex::class)
            ->assertSet('perPage', 25)
            ->assertSet('page', 2);

        $this->assertStringContainsString('perPage=25', $component->instance()->pageUrl(3));
        $component->call('storeNote', $agreement->uuid, [
            'catatan_baru' => 'Per page note',
            'tanggal_input' => '20/03/2026',
        ])->assertRedirect(route('documents.index', [
            'dept' => 'MHO',
            'company' => 'ALL',
            'status' => 'all',
            'doc_type' => 'ALL',
            'proses' => 'ALL',
            'sort' => 'default',
            'dir' => 'asc',
            'p' => 2,
            'perPage' => 25,
        ]));
    }

    public function test_per_page_is_clamped_for_query_state_urls_and_updates(): void
    {
        $admin = $this->user('admin');

        foreach ([0 => 0, -5 => 10, 500 => 10] as $input => $expected) {
            $component = Livewire::actingAs($admin)
                ->withQueryParams(['perPage' => $input])
                ->test(DocumentsIndex::class)
                ->assertSet('perPage', $expected);

            if ($expected === 10) {
                $this->assertStringNotContainsString('perPage=', $component->instance()->pageUrl(2));
            } else {
                $this->assertStringContainsString('perPage='.$expected, $component->instance()->pageUrl(2));
            }
        }

        $component = Livewire::actingAs($admin)->test(DocumentsIndex::class);
        $component->set('perPage', 0)->assertSet('perPage', 0);
        $component->set('perPage', 500)->assertSet('perPage', 10);
    }

    public function test_detail_aborts_not_found_when_agreement_disappears_before_render(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);
        $component = Livewire::actingAs($admin)->test(DocumentDetail::class, ['document' => $agreement->uuid]);

        Agreement::whereKey($agreement->id)->delete();

        $component->call('$refresh')->assertStatus(404);
    }
}
