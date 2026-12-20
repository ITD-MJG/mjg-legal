<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'allowed_departments' => 'ALL',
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
            'status' => 'ALL',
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
            ->assertSee('Selamat Datang, '.$admin->nama_lengkap.'!')
            ->assertSee('Selamat datang di Dashboard Monitoring Sistem Arsip Legal')
            ->assertSee('All Submission')
            ->assertSee('Submission')
            ->assertSee('In Progress')
            ->assertSee('Completed')
            ->assertSee('Dashboard Customer')
            ->assertSee('Filter')
            ->assertSee('Update Process Status')
            ->assertSee('Add Note')
            ->assertSee('Update Drafting Dates')
            ->assertSee('Fill Document Number')
            ->assertSee('Add Department')
            ->assertDontSee('Total documents')
            ->assertDontSee('+ Add New Document')
            ->assertDontSee('+ Add Department');

        Livewire::actingAs($admin)
            ->test(DashboardIndex::class)
            ->assertSet('dept', 'ALL')
            ->assertSet('company', 'ALL')
            ->assertSet('status', 'ALL')
            ->assertSet('doc_type', 'ALL')
            ->assertSet('proses', 'ALL')
            ->assertSet('date_field', '')
            ->assertSet('date_from', '')
            ->assertSet('date_to', '')
            ->assertSet('q', '')
            ->assertSet('sort', 'default')
            ->assertSet('dir', 'asc')
            ->assertSet('pending_docno', '')
            ->assertSet('perPage', 15)
            ->assertSet('page', 1);
    }

    public function test_documents_index_renders_livewire_with_stats_buttons_and_gated_actions(): void
    {
        $admin = $this->user('admin');
        $this->agreement($admin, ['customer' => 'Documents Customer']);

        $this->actingAs($admin)->get('/documents')
            ->assertOk()
            ->assertSeeLivewire(DocumentsIndex::class)
            ->assertSee('Documents')
            ->assertSee('Manage legal documents, monitor statuses, and track expiry dates.')
            ->assertSee('+ Add New Document')
            ->assertSee('+ Add Department')
            ->assertSee('Total documents')
            ->assertSee('Safe')
            ->assertSee('Deadline')
            ->assertSee('Urgent')
            ->assertSee('Expired')
            ->assertSee('Documents Customer')
            ->assertSee('All Submission')
            ->assertSee('Filter')
            ->assertSee('Update Process Status')
            ->assertSee('Add Note')
            ->assertSee('Update Drafting Dates')
            ->assertSee('Fill Document Number')
            ->assertSee('Add Department');

        $legacy = $this->user('user');
        $this->actingAs($legacy)->get('/documents')
            ->assertOk()
            ->assertSeeLivewire(DocumentsIndex::class)
            ->assertSee('+ Add New Document')
            ->assertDontSee('+ Add Department');
    }

    public function test_documents_resource_routes_render_crud_pages(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);

        $this->actingAs($admin)->get('/documents/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Create')
                ->has('allowedDocTypes')
                ->has('departments')
                ->has('nextNums'));

        $this->actingAs($admin)->get('/documents/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Detail')
                ->where('id', $agreement->id)
                ->has('histories')
                ->has('expInfo'));

        $this->actingAs($admin)->get('/documents/'.$agreement->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Edit')
                ->where('id', $agreement->id)
                ->has('agr')
                ->has('departments'));
    }

    public function test_static_document_type_routes_still_resolve_before_dynamic_document_routes(): void
    {
        $custom = DocumentType::create(['code' => 'ROUTE_TEST_TYPE', 'title' => 'Route Test Type', 'is_active' => true]);

        $index = Route::getRoutes()->match(\Illuminate\Http\Request::create('/documents/types', 'GET'));
        $create = Route::getRoutes()->match(\Illuminate\Http\Request::create('/documents/types/create', 'GET'));
        $edit = Route::getRoutes()->match(\Illuminate\Http\Request::create('/documents/types/'.$custom->uuid.'/edit', 'GET'));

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
        $this->actingAs($admin);

        $response = $this->post('/documents', [
            'doc_type' => 'COOPERATION',
            'department' => 'MHO',
            'document_number' => 'NEW-001',
            'customer' => 'New Customer',
            'product_description' => 'New Product',
            'expiry_date_na' => '1',
            'status_proses' => 'PENGAJUAN',
            'note' => '',
            'tanggal_input' => '15/01/2026',
        ]);
        $response->assertRedirect('/documents?dept=MHO&doc_type=COOPERATION');
        $this->assertDatabaseHas('agreements', ['document_number' => 'NEW-001', 'customer' => 'New Customer']);
        $agreement = Agreement::where('document_number', 'NEW-001')->firstOrFail();
        $this->assertSame('CREATE', AgreementHistory::where('agreement_id', $agreement->id)->first()->aksi);

        $this->patch('/documents/'.$agreement->id, [
            'department' => 'MHO',
            'document_number' => 'NEW-001',
            'customer' => 'Updated Customer',
            'product_description' => 'Updated Product',
            'status_proses' => 'BERJALAN',
            'note' => 'Note',
            'created_by_log' => 'RT1, 15 JAN 2026',
        ])->assertRedirect('/documents?dept=MHO&doc_type=COOPERATION');
        $this->assertSame('Updated Customer', $agreement->fresh()->customer);

        $this->post('/documents/'.$agreement->id.'/status', [
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '20/03/2026',
            'catatan_status' => 'Done',
        ])->assertRedirect();
        $fresh = $agreement->fresh();
        $this->assertSame('SELESAI', $fresh->status_proses);
        $this->assertSame('2026-03-20', $fresh->tanggal_selesai);

        $this->post('/documents/'.$agreement->id.'/notes', [
            'catatan_baru' => 'Follow up note',
            'tanggal_input' => '21/03/2026',
        ])->assertRedirect();
        $this->assertStringContainsString('Follow up note', $agreement->fresh()->note);

        $file = UploadedFile::fake()->create('signed.pdf', 10, 'application/pdf');
        $this->post('/documents/'.$agreement->id.'/file', ['file_dokumen' => $file])->assertRedirect();
        $this->assertNotNull($agreement->fresh()->file_attachment);

        $this->post('/documents/bulk-delete', ['agreement_ids' => [$agreement->id]])->assertRedirect();
        $this->assertDatabaseMissing('agreements', ['id' => $agreement->id]);
    }

    public function test_drafting_routes_guard_doc_number_and_update_dates(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $this->post('/documents', [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'customer' => 'PT Saba',
            'product_description' => 'HISCL 5000',
            'form_of_agreement' => 'KSO',
            'status_proses' => 'PENGAJUAN',
        ])->assertRedirect('/documents?dept=MBB&doc_type=DRAFTING_REVIEW');

        $agreement = Agreement::where('doc_type', 'DRAFTING_REVIEW')->firstOrFail();

        $this->post('/documents/'.$agreement->id.'/document-number', ['document_number' => '051.1'])
            ->assertRedirect();
        $this->assertSame('051.1', $agreement->fresh()->document_number);

        $this->post('/documents/'.$agreement->id.'/drafting-dates', [
            'requested_date' => '02/01/2022',
            'review_sent_1' => '10/01/2022',
            'review_received_1' => '20/01/2022',
            'review_received_2_na' => '1',
        ])->assertRedirect();
        $this->assertSame('2022-01-02', $agreement->fresh()->requested_date);
        $this->assertSame('N/A', $agreement->fresh()->review_received_2);

        $this->post('/departments', ['kode_dept' => 'NEWD', 'nama_dept' => 'New Division'])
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
            'dashboard.index', 'documents.index', 'documents.create', 'documents.store',
            'documents.edit', 'documents.update', 'documents.destroy', 'documents.show',
            'documents.bulk-delete', 'documents.status.update', 'documents.notes.store',
            'documents.drafting-dates.update', 'documents.document-number.update', 'documents.file.store',
        ] as $kept) {
            $this->assertTrue(Route::has($kept), "Route {$kept} should exist.");
        }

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
            ->assertSet('status', 'ALL')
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
                'status' => 'ACTIVE',
                'date_field' => 'expiry_date',
                'date_from' => '01/01/2026',
                'date_to' => '31/12/2026',
                'q' => 'License',
                'pending_docno' => '1',
            ])
            ->test(DashboardIndex::class)
            ->assertSet('dept', 'MHO')
            ->assertSet('company', 'Medquest Jaya Global')
            ->assertSet('status', 'ACTIVE')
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
            ->call('updateStatus', $agreement->uuid, [
                'status_proses' => 'SELESAI',
                'tanggal_selesai' => '20/03/2026',
            ])
            ->assertRedirect($this->listingRedirectUrl('documents.index'));
        $this->assertSame('SELESAI', $agreement->fresh()->status_proses);
        $this->assertSame('2026-03-20', $agreement->fresh()->tanggal_selesai);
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
        $this->assertStringContainsString('Invalid New Expiry Date', (string) ($this->lastToast()['description'] ?? ''));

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
        $this->assertStringContainsString('Invalid date format', (string) ($this->lastToast()['description'] ?? ''));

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
        $this->assertStringContainsString('Please enter a valid Document Number.', (string) ($this->lastToast()['description'] ?? ''));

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
            'status' => 'ACTIVE',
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
            ->call('updateStatus', $agreement->uuid, [
                'status_proses' => 'SELESAI',
                'tanggal_selesai' => '20/03/2026',
            ])
            ->assertRedirect(route('documents.index', $query));

        $this->assertSame('SELESAI', $agreement->fresh()->status_proses);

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
            ->set('statusForm.status_proses', 'SELESAI')
            ->assertSet('page', 3)
            ->set('noteForm.catatan_baru', 'A note')
            ->assertSet('page', 3)
            ->set('draftingForm.review_sent_1', '10/01/2022')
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
        $agreement = $this->agreement($admin, ['department' => 'LAC']);
        $legacy = $this->user('user', [
            'departemen_default' => 'MHO',
            'allowed_departments' => 'MHO',
        ]);

        $this->actingAs($legacy)
            ->post('/documents/'.$agreement->id.'/notes', ['catatan_baru' => 'Hacked']);

        $this->assertSame('N/A', $agreement->fresh()->note);

        $this->actingAs($legacy)
            ->delete('/documents/'.$agreement->id);
        $this->assertDatabaseHas('agreements', ['id' => $agreement->id]);
    }

    public function test_custom_active_document_types_appear_in_create_form_and_detail_exposes_db_type_label(): void
    {
        $admin = $this->user('admin');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->actingAs($admin)->get('/documents/create?doc_type=LICENSE')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Create')
                ->where('selectedDocType', 'LICENSE')
                ->where('allowedDocTypes', fn ($types) => collect($types)->contains('LICENSE')
                    && ! collect($types)->contains('RETIRED'))
                ->where('nextNums.LICENSE', 1));

        $agreement = $this->agreement($admin, ['doc_type' => 'LICENSE']);

        $this->actingAs($admin)->get('/documents/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Detail')
                ->where('typeLabel', 'License Agreement'));

        $this->actingAs($admin)->get('/documents/'.$agreement->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Edit')
                ->where('typeLabel', 'License Agreement'));
    }
}
