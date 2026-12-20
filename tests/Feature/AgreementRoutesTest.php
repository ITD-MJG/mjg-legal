<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'no_urut_dokumen' => 700,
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

    public function test_guest_is_redirected_and_dashboard_renders_new_props(): void
    {
        $this->get('/agreements')->assertRedirect(route('login'));

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/agreements')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Index')
                ->has('filters')
                ->has('counts')
                ->has('stats')
                ->has('agreements')
                ->has('pagination'));
    }

    public function test_documents_resource_routes_render_index_and_crud_pages(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);

        $this->actingAs($admin)->get('/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Index')
                ->where('isDocumentsResource', true)
                ->has('counts')
                ->has('stats')
                ->has('agreements')
                ->has('filters'));

        $this->actingAs($admin)->get('/documents/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Agreements/Detail'));

        $this->actingAs($admin)->get('/documents/'.$agreement->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Agreements/Edit'));
    }

    public function test_create_and_edit_forms_render_with_expected_props(): void
    {
        $admin = $this->user('admin');
        $agreement = $this->agreement($admin);

        $this->actingAs($admin)->get('/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Create')
                ->has('allowedDocTypes')
                ->has('departments')
                ->has('nextNums'));

        $this->actingAs($admin)->get('/edit/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Edit')
                ->where('id', $agreement->id)
                ->has('agr')
                ->has('departments'));

        $this->actingAs($admin)->get('/detail/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Detail')
                ->where('id', $agreement->id)
                ->has('histories')
                ->has('expInfo'));
    }

    public function test_canonical_agreement_endpoints_work_for_start_to_finish(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $response = $this->post('/agreements', [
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
        $response->assertRedirect('/agreements?dept=MHO&doc_type=COOPERATION');
        $this->assertDatabaseHas('agreements', ['document_number' => 'NEW-001', 'customer' => 'New Customer']);
        $agreement = Agreement::where('document_number', 'NEW-001')->firstOrFail();
        $this->assertSame('CREATE', AgreementHistory::where('agreement_id', $agreement->id)->first()->aksi);

        $this->patch('/agreements/'.$agreement->id, [
            'department' => 'MHO',
            'document_number' => 'NEW-001',
            'customer' => 'Updated Customer',
            'product_description' => 'Updated Product',
            'status_proses' => 'BERJALAN',
            'note' => 'Note',
            'created_by_log' => 'RT1, 15 JAN 2026',
        ])->assertRedirect('/agreements?dept=MHO&doc_type=COOPERATION');
        $this->assertSame('Updated Customer', $agreement->fresh()->customer);

        $this->post('/agreements/'.$agreement->id.'/status', [
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '20/03/2026',
            'catatan_status' => 'Done',
        ])->assertRedirect();
        $fresh = $agreement->fresh();
        $this->assertSame('SELESAI', $fresh->status_proses);
        $this->assertSame('2026-03-20', $fresh->tanggal_selesai);

        $this->post('/agreements/'.$agreement->id.'/notes', [
            'catatan_baru' => 'Follow up note',
            'tanggal_input' => '21/03/2026',
        ])->assertRedirect();
        $this->assertStringContainsString('Follow up note', $agreement->fresh()->note);

        $file = UploadedFile::fake()->create('signed.pdf', 10, 'application/pdf');
        $this->post('/agreements/'.$agreement->id.'/file', ['file_dokumen' => $file])->assertRedirect();
        $this->assertNotNull($agreement->fresh()->file_attachment);

        $this->post('/agreements/bulk-delete', ['agreement_ids' => [$agreement->id]])->assertRedirect();
        $this->assertDatabaseMissing('agreements', ['id' => $agreement->id]);
    }

    public function test_drafting_routes_guard_doc_number_and_update_dates(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $this->post('/agreements', [
            'doc_type' => 'DRAFTING_REVIEW',
            'department' => 'MBB',
            'customer' => 'PT Saba',
            'product_description' => 'HISCL 5000',
            'form_of_agreement' => 'KSO',
            'status_proses' => 'PENGAJUAN',
        ])->assertRedirect('/agreements?dept=MBB&doc_type=DRAFTING_REVIEW');

        $agreement = Agreement::where('doc_type', 'DRAFTING_REVIEW')->firstOrFail();

        $this->post('/agreements/'.$agreement->id.'/document-number', ['document_number' => '051.1'])
            ->assertRedirect();
        $this->assertSame('051.1', $agreement->fresh()->document_number);

        $this->post('/agreements/'.$agreement->id.'/drafting-dates', [
            'requested_date' => '02/01/2022',
            'review_sent_1' => '10/01/2022',
            'review_received_1' => '20/01/2022',
            'review_received_2_na' => '1',
        ])->assertRedirect();
        $this->assertSame('2022-01-02', $agreement->fresh()->requested_date);
        $this->assertSame('N/A', $agreement->fresh()->review_received_2);

        $this->post('/departments', ['kode_dept' => 'NEWD', 'nama_dept' => 'New Division'])
            ->assertRedirect('/agreements?dept=NEWD');
        $this->assertDatabaseHas('departments', ['kode_dept' => 'NEWD']);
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
            ->post('/agreements/'.$agreement->id.'/notes', ['catatan_baru' => 'Hacked']);

        $this->assertSame('N/A', $agreement->fresh()->note);

        $this->actingAs($legacy)
            ->delete('/agreements/'.$agreement->id);
        $this->assertDatabaseHas('agreements', ['id' => $agreement->id]);
    }
    public function test_custom_active_document_types_appear_in_create_form_and_detail_exposes_db_type_label(): void
    {
        $admin = $this->user('admin');
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->actingAs($admin)->get('/create?doc_type=LICENSE')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Create')
                ->where('selectedDocType', 'LICENSE')
                ->where('allowedDocTypes', fn ($types) => collect($types)->contains('LICENSE')
                    && ! collect($types)->contains('RETIRED'))
                ->where('nextNums.LICENSE', 1));

        $agreement = $this->agreement($admin, ['doc_type' => 'LICENSE']);

        $this->actingAs($admin)->get('/detail/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Detail')
                ->where('typeLabel', 'License Agreement'));

        $this->actingAs($admin)->get('/edit/'.$agreement->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Agreements/Edit')
                ->where('typeLabel', 'License Agreement'));
    }

}
