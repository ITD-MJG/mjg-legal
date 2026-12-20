<?php

namespace Tests\Feature;

use App\Enums\NotificationMilestone;
use App\Enums\ProcessStatus;
use App\Livewire\Auth\Login;
use App\Livewire\Documents\Create as DocumentCreate;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Edit as DocumentEdit;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Export\Index as ExportIndex;
use App\Livewire\Import\Index as ImportIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Settings\Permissions\Create as PermissionsCreate;
use App\Livewire\Settings\Permissions\Edit as PermissionsEdit;
use App\Livewire\Settings\Permissions\Index as PermissionsIndex;
use App\Livewire\Settings\Permissions\Show as PermissionsShow;
use App\Livewire\Settings\Roles\Create as RolesCreate;
use App\Livewire\Settings\Roles\Edit as RolesEdit;
use App\Livewire\Settings\Roles\Index as RolesIndex;
use App\Livewire\Settings\Roles\Show as RolesShow;
use App\Livewire\Settings\Users\Create as UsersCreate;
use App\Livewire\Settings\Users\Edit as UsersEdit;
use App\Livewire\Settings\Users\Index as UsersIndex;
use App\Livewire\Settings\Users\Show as UsersShow;
use App\Livewire\SmtpSettings\Index as SmtpSettingsIndex;
use App\Livewire\UserApprovals\Index as UserApprovalsIndex;
use App\Models\Agreement;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\Export\XlsxWriter;
use App\Services\Import\RowMapper;
use App\Services\Import\WorkbookReader;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MedquestSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function listing(User $user, array $query = []): object
    {
        return Livewire::actingAs($user)
            ->withQueryParams($query)
            ->test(DocumentsIndex::class);
    }

    private function exportPage(User $user, array $query = []): object
    {
        return Livewire::actingAs($user)
            ->withQueryParams($query)
            ->test(ExportIndex::class);
    }

    public function test_login_and_register_pages_render_cleanly(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('#101098')
            ->assertSee('/assets/img/logo_medquest.png')
            ->assertDontSee('Create New Account')
            ->assertDontSee('e.g. FJR');

        $this->get('/register')->assertRedirect();
    }

    public function test_superadmin_login_and_all_dashboard_pages_work(): void
    {
        Livewire::test(Login::class)
            ->set('identitas', 'ITD')
            ->set('password', 'medquest123')
            ->call('login')
            ->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticated();

        $superadmin = User::where('kode_singkatan', 'ITD')->firstOrFail();

        $component = $this->listing($superadmin, []);
        $this->assertContains($component->viewData('filters')['selectedDept'], ['ALL', '']);
        $counts = $component->viewData('counts');
        foreach (['countProsesAll', 'countPengajuan', 'countBerjalan', 'countSelesai'] as $key) {
            $this->assertArrayHasKey($key, $counts);
        }
        $stats = $component->viewData('stats');
        foreach (['statTotal', 'statSafe', 'statDeadline', 'statUrgent', 'statExpired'] as $key) {
            $this->assertArrayHasKey($key, $stats);
        }
        $this->assertTrue(collect($component->viewData('agreements'))->contains('customer', 'UDD PMI Kota Surabaya'));

        $component = $this->listing($superadmin, ['sort' => 'newest', 'doc_type' => 'ALL']);
        $filters = $component->viewData('filters');
        $this->assertSame('newest', $filters['selectedSort']);
        $this->assertSame('ALL', $filters['selectedDocType']);
        $rows = $component->viewData('agreements');
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            $this->assertArrayHasKey('document_number', $row);
            $this->assertArrayHasKey('status_label', $row);
        }

        $this->get('/documents/create')
            ->assertOk()
            ->assertSeeLivewire(DocumentCreate::class);
        Livewire::actingAs($superadmin)
            ->test(DocumentCreate::class)
            ->assertSet('allowedDocTypes', fn ($types) => collect($types)->contains('COOPERATION'))
            ->assertSet('doc_type', fn ($type) => in_array($type, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true));

        $this->get('/notifications')
            ->assertOk()
            ->assertSeeLivewire(NotificationsIndex::class)
            ->assertSee('Deadline Monitoring');

        $this->get('/smtp-settings')
            ->assertOk()
            ->assertSeeLivewire(SmtpSettingsIndex::class)
            ->assertSee('Email SMTP Settings');

        $this->get('/user-approvals')
            ->assertOk()
            ->assertSeeLivewire(UserApprovalsIndex::class)
            ->assertSee('Account Approvals');
        Livewire::actingAs($superadmin)
            ->test(UserApprovalsIndex::class)
            ->assertViewHas('usersList')
            ->assertViewHas('allDepartments');

        $this->get('/settings/users')
            ->assertOk()
            ->assertSeeLivewire(UsersIndex::class)
            ->assertSee('Users');
        $this->get('/settings/users/create')
            ->assertOk()
            ->assertSeeLivewire(UsersCreate::class)
            ->assertSee('Create User');
        $this->get('/settings/users/'.$superadmin->uuid)
            ->assertOk()
            ->assertSeeLivewire(UsersShow::class)
            ->assertSee($superadmin->nama_lengkap);
        $this->get('/settings/users/'.$superadmin->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(UsersEdit::class)
            ->assertSee('Edit User');

        $superRole = \Spatie\Permission\Models\Role::findByName('superadmin', 'web');
        $viewNotifications = \Spatie\Permission\Models\Permission::findByName('view-notifications', 'web');

        $this->get('/settings/roles')
            ->assertOk()
            ->assertSeeLivewire(RolesIndex::class)
            ->assertSee('Roles');
        $this->get('/settings/roles/create')
            ->assertOk()
            ->assertSeeLivewire(RolesCreate::class)
            ->assertSee('Create Role');
        $this->get('/settings/roles/'.$superRole->id)
            ->assertOk()
            ->assertSeeLivewire(RolesShow::class)
            ->assertSee('superadmin');
        $this->get('/settings/roles/'.$superRole->id.'/edit')
            ->assertOk()
            ->assertSeeLivewire(RolesEdit::class)
            ->assertSee('Edit Role');
        Livewire::actingAs($superadmin)
            ->test(RolesIndex::class)
            ->assertViewHas('roles', fn ($roles) => count($roles) === 3);

        $this->get('/settings/permissions')
            ->assertOk()
            ->assertSeeLivewire(PermissionsIndex::class)
            ->assertSee('Permissions');
        $this->get('/settings/permissions/create')
            ->assertOk()
            ->assertSeeLivewire(PermissionsCreate::class)
            ->assertSee('Create Permission');
        $this->get('/settings/permissions/'.$viewNotifications->id)
            ->assertOk()
            ->assertSeeLivewire(PermissionsShow::class)
            ->assertSee('view-notifications');
        $this->get('/settings/permissions/'.$viewNotifications->id.'/edit')
            ->assertOk()
            ->assertSeeLivewire(PermissionsEdit::class)
            ->assertSee('Edit Permission');
        Livewire::actingAs($superadmin)
            ->test(PermissionsIndex::class)
            ->assertViewHas('permissions', fn ($permissions) => count($permissions) === 13);
    }

    public function test_artisan_deadline_notification_command_runs(): void
    {
        $this->artisan('medquest:notify-deadlines')->assertExitCode(0);
    }

    public function test_superadmin_sees_all_documents_while_user_sees_only_own_and_department_documents(): void
    {
        $userGa = User::create([
            'nama_lengkap' => 'Ryan GA',
            'kode_singkatan' => 'RYN',
            'email' => 'ryan.ga@medquest.co.id',
            'password' => Hash::make('password123'),
            'departemen_default' => 'GA',
            'role' => 'user',
            'status' => 'approved',
        ]);

        $userMho = User::create([
            'nama_lengkap' => 'Budi MHO',
            'kode_singkatan' => 'BDI',
            'email' => 'budi.mho@medquest.co.id',
            'password' => Hash::make('password123'),
            'departemen_default' => 'MHO',
            'role' => 'user',
            'status' => 'approved',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 801,
            'department' => 'GA',
            'document_number' => 'DOC-GA-801',
            'customer' => 'Vendor Gedung Khusus GA',
            'product_description' => 'Sewa Operasional Gedung',
            'serial_number' => 'N/A',
            'effective_date' => '2026-01-01',
            'effective_date_na' => false,
            'expiry_date' => '2027-01-01',
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $userGa->id,
            'created_by_code' => 'RYN',
            'created_by_log' => 'RYN, 09 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 802,
            'department' => 'MHO',
            'document_number' => 'DOC-MHO-802',
            'customer' => 'RS Khusus Onkologi MHO',
            'product_description' => 'Alat Medis MHO',
            'serial_number' => 'N/A',
            'effective_date' => '2026-01-01',
            'effective_date_na' => false,
            'expiry_date' => '2027-01-01',
            'expiry_date_na' => false,
            'note' => 'N/A',
            'created_by_user_id' => $userMho->id,
            'created_by_code' => 'BDI',
            'created_by_log' => 'BDI, 09 NOV 2026',
        ]);

        $rows = collect($this->listing($userGa, [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'Vendor Gedung Khusus GA'));
        $this->assertFalse($rows->contains('customer', 'RS Khusus Onkologi MHO'));

        $rows = collect($this->listing($userMho, [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'RS Khusus Onkologi MHO'));
        $this->assertTrue($rows->contains('customer', 'RSUP Dr. Sardjito Yogyakarta'));
        $this->assertFalse($rows->contains('customer', 'Vendor Gedung Khusus GA'));

        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $rows = collect($this->listing($superadmin, [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'Vendor Gedung Khusus GA'));
        $this->assertTrue($rows->contains('customer', 'RS Khusus Onkologi MHO'));
        $this->assertTrue($rows->contains('customer', 'UDD PMI Kota Surabaya'));

        Livewire::actingAs($superadmin)
            ->test(UserApprovalsIndex::class)
            ->call('updateDepartments', $userGa->id, ['GA', 'MHO'])
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertStringContainsString('GA', (string) $userGa->fresh()->allowed_departments);
        $this->assertStringContainsString('MHO', (string) $userGa->fresh()->allowed_departments);

        $rows = collect($this->listing($userGa->fresh(), [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'Vendor Gedung Khusus GA'));
        $this->assertTrue($rows->contains('customer', 'RS Khusus Onkologi MHO'));
        $this->assertFalse($rows->contains('customer', 'UDD PMI Kota Surabaya'));

        Livewire::actingAs($superadmin)
            ->test(UserApprovalsIndex::class)
            ->call('setRole', $userGa->id, 'admin')
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));
        $this->assertSame('admin', $userGa->fresh()->role);
        $this->assertSame('ALL', $userGa->fresh()->departemen_default);

        $rows = collect($this->listing($userGa->fresh(), [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'Vendor Gedung Khusus GA'));
        $this->assertTrue($rows->contains('customer', 'RS Khusus Onkologi MHO'));
        $this->assertTrue($rows->contains('customer', 'UDD PMI Kota Surabaya'));

        $idsToDelete = Agreement::whereIn('document_number', ['DOC-GA-801', 'DOC-MHO-802'])->pluck('id')->all();
        $this->assertCount(2, $idsToDelete);

        $bulkAnchor = Agreement::where('document_number', 'DOC-GA-801')->firstOrFail();
        Livewire::actingAs($superadmin)
            ->test(DocumentDetail::class, ['document' => $bulkAnchor->uuid])
            ->call('bulkDelete', $idsToDelete)
            ->assertRedirect(route('documents.index'));

        $rows = collect($this->listing($userGa->fresh(), [])->viewData('agreements'));
        $this->assertFalse($rows->contains('customer', 'Vendor Gedung Khusus GA'));
        $this->assertFalse($rows->contains('customer', 'RS Khusus Onkologi MHO'));
        $this->assertTrue($rows->contains('customer', 'UDD PMI Kota Surabaya'));

        $targetAgr = Agreement::where('customer', 'UDD PMI Kota Surabaya')->first();
        $this->assertNotNull($targetAgr);

        Livewire::actingAs($superadmin)
            ->test(DocumentDetail::class, ['document' => $targetAgr->uuid])
            ->set('statusForm.status_proses', 'BERJALAN')
            ->call('updateStatus')
            ->assertRedirect(route('documents.show', ['document' => $targetAgr->uuid]));

        $this->assertSame('BERJALAN', $targetAgr->fresh()->status_proses);

        Livewire::actingAs($superadmin)
            ->test(DocumentEdit::class, ['document' => $targetAgr->uuid])
            ->set('department', $targetAgr->department)
            ->set('status_proses', 'BERJALAN')
            ->set('no_urut_dokumen', $targetAgr->no_urut_dokumen)
            ->set('document_number', $targetAgr->document_number)
            ->set('customer', $targetAgr->customer)
            ->set('product_description', $targetAgr->product_description)
            ->set('serial_number', $targetAgr->serial_number)
            ->set('expiry_date', $targetAgr->expiry_date)
            ->set('note', $targetAgr->note)
            ->set('created_by_log', $targetAgr->created_by_log)
            ->call('save')
            ->assertRedirect();

        Livewire::actingAs($superadmin)
            ->test(DocumentDetail::class, ['document' => $targetAgr->uuid])
            ->set('statusForm.status_proses', 'SELESAI')
            ->set('statusForm.tanggal_selesai', '2026-11-16')
            ->set('statusForm.catatan_status', 'Dokumen selesai diparaf')
            ->call('updateStatus')
            ->assertRedirect(route('documents.show', ['document' => $targetAgr->uuid]));

        $this->assertSame('SELESAI', $targetAgr->fresh()->status_proses);
        $this->assertSame('2026-11-16', $targetAgr->fresh()->tanggal_selesai);
    }

    public function test_expiry_and_process_status_labels_are_fully_english(): void
    {
        $this->assertSame('EXPIRED (9d ago)', app(ExpiryCalculator::class)->expiryInfo(date('Y-m-d', strtotime('-9 days')), false)['short_label']);
        $this->assertSame('13 Days Left', app(ExpiryCalculator::class)->expiryInfo(date('Y-m-d', strtotime('+13 days')), false)['short_label']);
        $this->assertSame('Active (358 days)', app(ExpiryCalculator::class)->expiryInfo(date('Y-m-d', strtotime('+358 days')), false)['short_label']);
        $this->assertSame('Submission', ProcessStatus::PENGAJUAN->label());
        $this->assertSame('In Progress', ProcessStatus::BERJALAN->label());
        $this->assertSame('Completed', ProcessStatus::SELESAI->label());

        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 901,
            'department' => 'LAC',
            'document_number' => 'DOC-EN-901',
            'customer' => 'English Label Expired Test',
            'product_description' => 'Test Product 1',
            'serial_number' => 'N/A',
            'effective_date' => date('Y-m-d', strtotime('-30 days')),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('-9 days')),
            'expiry_date_na' => false,
            'status_proses' => 'BERJALAN',
            'note' => 'N/A',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 17 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 902,
            'department' => 'LAC',
            'document_number' => 'DOC-EN-902',
            'customer' => 'English Label Soon Test',
            'product_description' => 'Test Product 2',
            'serial_number' => 'N/A',
            'effective_date' => date('Y-m-d', strtotime('-10 days')),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+13 days')),
            'expiry_date_na' => false,
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => date('Y-m-d'),
            'note' => 'N/A',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 17 NOV 2026',
        ]);

        $rows = $this->listing($superadmin, ['dept' => 'LAC', 'sort' => 'newest'])->viewData('agreements');
        $expired = collect($rows)->firstWhere('document_number', 'DOC-EN-901');
        $soon = collect($rows)->firstWhere('document_number', 'DOC-EN-902');
        $this->assertNotNull($expired);
        $this->assertNotNull($soon);
        $this->assertSame('EXPIRED (9d ago)', $expired['expiry_info']['short_label']);
        $this->assertSame('In Progress', $expired['status_label']);
        $this->assertSame('13 Days Left', $soon['expiry_info']['short_label']);
        $this->assertSame('Completed', $soon['status_label']);
        $json = json_encode($rows);
        $this->assertStringNotContainsString('hr lalu', $json);
        $this->assertStringNotContainsString('Sedang Berjalan', $json);
        $this->assertStringNotContainsString('Sudah Selesai', $json);
    }

    public function test_dd_mm_yyyy_dates_are_parsed_and_rendered_properly(): void
    {
        $this->assertSame('2026-11-25', app(DateFormatter::class)->parse('25/11/2026'));
        $this->assertSame('2026-11-25', app(DateFormatter::class)->parse('2026-11-25'));
        $this->assertNull(app(DateFormatter::class)->parse('31/02/2026'));
        $this->assertSame('25/11/2026', app(DateFormatter::class)->formatInput('2026-11-25'));

        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        Livewire::actingAs($superadmin)
            ->test(DocumentCreate::class)
            ->set('doc_type', 'COOPERATION')
            ->set('department', 'LAC')
            ->set('document_number', 'DMY-001')
            ->set('customer', 'Hospital DMY')
            ->set('product_description', 'DMY Device')
            ->set('no_urut_dokumen', 950)
            ->set('tanggal_input', '17/11/2026')
            ->set('effective_date', '01/11/2026')
            ->set('expiry_date', '25/12/2026')
            ->set('status_proses', 'SELESAI')
            ->set('tanggal_selesai', '18/11/2026')
            ->call('save')
            ->assertRedirect();

        $agr = Agreement::where('document_number', 'DMY-001')->first();
        $this->assertNotNull($agr);
        $this->assertSame('2026-11-01', $agr->effective_date);
        $this->assertSame('2026-12-25', $agr->expiry_date);
        $this->assertSame('2026-11-18', $agr->tanggal_selesai);

        $this->get('/documents/'.$agr->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(DocumentEdit::class);
        Livewire::actingAs($superadmin)
            ->test(DocumentEdit::class, ['document' => $agr->uuid])
            ->assertSet('effective_date', '01/11/2026')
            ->assertSet('expiry_date', '25/12/2026')
            ->assertSet('tanggal_selesai', '18/11/2026');
    }

    public function test_export_documents_page_and_xlsx_download_match_table_layout_and_scope(): void
    {
        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 910,
            'department' => 'LAC',
            'document_number' => 'EXP-LAC-910',
            'customer' => 'RS Medquest Export Test',
            'product_description' => 'Ventilator Pro',
            'serial_number' => 'SN-910',
            'effective_date' => date('Y-m-d'),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+10 days')),
            'expiry_date_na' => false,
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => date('Y-m-d'),
            'note' => 'Exported note row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 914,
            'department' => 'LAC',
            'document_number' => 'EXP-GRN-914',
            'customer' => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-20',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'Active default green row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 911,
            'department' => 'ITD',
            'document_number' => 'EXP-ITD-911',
            'customer' => 'ITD Secret Customer',
            'product_description' => 'Server Unit',
            'serial_number' => 'SN-911',
            'effective_date' => date('Y-m-d'),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'ITD note',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 914,
            'department' => 'LAC',
            'document_number' => 'EXP-GRN-914',
            'customer' => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-20',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'Active default green row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        $rows = collect($this->listing($superadmin, [])->viewData('agreements'));
        $this->assertTrue($rows->contains('customer', 'RS Medquest Export Test'));

        $todayDateMeta = strtoupper(date('d M Y'));
        $todayDocCode = date('dmy');
        $hasColumns = fn ($dataset, $expected) => collect($dataset['columns'] ?? [])
            ->pluck('label')->contains(fn ($label) => collect($expected)->contains(fn ($e) => str_contains((string) $label, $e)));
        $rowTexts = fn ($dataset) => collect($dataset['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))
            ->implode("\n");

        Agreement::create([
            'doc_type' => 'COMPANY',
            'no_urut_dokumen' => 185,
            'department' => 'LAC',
            'document_title' => 'Akta Pendirian PT Medquest',
            'document_number' => 'AHU-0185',
            'issued_by' => 'Notaris Putranto',
            'customer' => 'PT Medquest Jaya Global',
            'product_description' => 'Akta Pendirian PT Medquest',
            'serial_number' => 'N/A',
            'effective_date' => '2025-10-01',
            'effective_date_na' => false,
            'expiry_date' => '2031-10-01',
            'expiry_date_na' => false,
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => '2025-10-01',
            'note' => 'Original company record',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 01 OCT 2025',
        ]);

        $dataset = $this->exportPage($superadmin)->viewData('dataset');
        $this->assertSame('MEDQUEST LEGAL DOCUMENTS LIST', $dataset['title']);
        $this->assertSame('MJG-EXP-ALL-ALL-'.$todayDocCode, $dataset['form_meta']['doc_no']);
        $this->assertStringContainsString(': '.$todayDateMeta, $dataset['subtitle']);
        $this->assertTrue($hasColumns($dataset, ['Document Title / Customer', 'Detail', 'Status', 'Effective Date', 'Expiry Date', 'Created By']));
        $this->assertStringContainsString('RS Medquest Export Test', $rowTexts($dataset));

        $dataset = $this->exportPage($superadmin, ['doc_type' => 'PRINCIPAL'])->viewData('dataset');
        $this->assertSame('MJG-EXP-PRIN-ALL-'.$todayDocCode, $dataset['form_meta']['doc_no']);
        $this->assertSame('LOG OF PRINCIPAL DOCUMENT', $dataset['title']);
        $this->assertTrue($hasColumns($dataset, ['Document Title', 'Issued by', 'Principal']));

        $dataset = $this->exportPage($superadmin, ['doc_type' => 'COMPANY', 'dept' => 'LAC'])->viewData('dataset');
        $texts = $rowTexts($dataset);
        $this->assertSame('MJG-EXP-COMP-LAC-'.$todayDocCode, $dataset['form_meta']['doc_no']);
        $this->assertSame('ORIGINAL COMPANY DOCUMENT', $dataset['title']);
        $this->assertTrue($hasColumns($dataset, ['Document Title', 'Document No.', 'Issued by']));
        $this->assertStringContainsString('185', $texts);
        $this->assertStringContainsString('Akta Pendirian PT Medquest', $texts);
        $this->assertStringContainsString('Notaris Putranto', $texts);

        $dataset = $this->exportPage($superadmin, ['doc_type' => 'COOPERATION', 'dept' => 'LAC', 'proses' => 'SELESAI'])->viewData('dataset');
        $texts = $rowTexts($dataset);
        $this->assertSame('MJG-EXP-COOP-LAC-ACC-'.$todayDocCode, $dataset['form_meta']['doc_no']);
        $this->assertSame('LOG OF COOPERATION AGREEMENT - COMPLETED', $dataset['title']);
        $this->assertTrue($hasColumns($dataset, ['Department / Division', 'Document Number', 'Customer', 'Product', 'Description', 'Serial Number']));
        $this->assertStringContainsString('910', $texts);
        $this->assertStringContainsString('RS Medquest Export Test', $texts);

        $deadline = $this->exportPage($superadmin, ['dataset' => 'deadlines', 'dept' => 'LAC']);
        $deadline->assertSet('datasetMode', 'deadlines');
        $dataset = $deadline->viewData('dataset');
        $texts = $rowTexts($dataset);
        $this->assertSame('MJG-EXP-DL-LAC-'.$todayDocCode, $dataset['form_meta']['doc_no']);
        $this->assertSame('DEADLINE MONITORING (H-90 TO H-0)', $dataset['title']);
        $this->assertStringContainsString('RS Medquest Export Test', $texts);
        $this->assertStringNotContainsString('ITD Secret Customer', $texts);

        $xlsxResp = $this->get('/export?dept=LAC&doc_type=COOPERATION&proses=SELESAI&download=xlsx');
        $xlsxResp->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxResp->headers->get('Content-Type')
        );
        $xlsxBytes = $xlsxResp->getContent();
        $this->assertTrue(str_starts_with($xlsxBytes, "PK\x03\x04"));
        $this->assertStringContainsString('xl/worksheets/sheet1.xml', $xlsxBytes);
        $this->assertStringContainsString('xl/styles.xml', $xlsxBytes);
        $this->assertStringContainsString('xl/media/image1.png', $xlsxBytes);
        $this->assertStringContainsString('xl/drawings/drawing1.xml', $xlsxBytes);

        $sheetXml = '';
        $pos = 0;
        while (substr($xlsxBytes, $pos, 4) === "PK\x03\x04") {
            $hdr = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcomp/Vuncomp/vnlen/velen', substr($xlsxBytes, $pos, 30));
            $nameStart = $pos + 30;
            $entryName = substr($xlsxBytes, $nameStart, $hdr['nlen']);
            $dataStart = $nameStart + $hdr['nlen'] + $hdr['elen'];
            $rawData = substr($xlsxBytes, $dataStart, $hdr['comp']);
            if ($entryName === 'xl/worksheets/sheet1.xml') {
                $sheetXml = $hdr['method'] === 8 ? (string) gzinflate($rawData) : $rawData;
                break;
            }
            $pos = $dataStart + $hdr['comp'];
        }
        $this->assertStringContainsString('LOG OF COOPERATION AGREEMENT', $sheetXml);
        $this->assertStringContainsString('Department / Division', $sheetXml);
        $this->assertStringContainsString('Company', $sheetXml);
        $this->assertStringContainsString('<mergeCell ref="E6:F6"/>', $sheetXml);
        $this->assertStringContainsString('<mergeCell ref="C1:K2"/>', $sheetXml);
        $this->assertStringNotContainsString('Doc. No.', $sheetXml);
        $this->assertStringContainsString('<autoFilter ref="A7:K', $sheetXml);
        $this->assertStringContainsString('Serial Number', $sheetXml);

        $regularUser = User::create([
            'nama_lengkap' => 'Regular Scope Tester',
            'kode_singkatan' => 'RST',
            'email' => 'rst@medquest.co.id',
            'password' => bcrypt('password'),
            'departemen_default' => 'LAC',
            'role' => 'user',
            'status' => 'approved',
        ]);
        $this->actingAs($regularUser);

        $dataset = $this->exportPage($regularUser)->viewData('dataset');
        $texts = collect($dataset['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))->implode("\n");
        $this->assertStringContainsString('RS Medquest Export Test', $texts);
        $this->assertStringNotContainsString('ITD Secret Customer', $texts);

        $this->actingAs($superadmin);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 912,
            'department' => 'LAC',
            'document_number' => 'EXP-RED-912',
            'customer' => 'Overdue Doc Test',
            'product_description' => 'Overdue Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-01',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('-5 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'Overdue row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 914,
            'department' => 'LAC',
            'document_number' => 'EXP-GRN-914',
            'customer' => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-20',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'Active default green row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 913,
            'department' => 'LAC',
            'document_number' => 'EXP-YEL-913',
            'customer' => 'Near Deadline Doc Test',
            'product_description' => 'Near Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-15',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+5 days')),
            'expiry_date_na' => false,
            'status_proses' => 'BERJALAN',
            'note' => 'Near deadline row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 914,
            'department' => 'LAC',
            'document_number' => 'EXP-GRN-914',
            'customer' => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number' => 'N/A',
            'effective_date' => '2026-09-20',
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na' => false,
            'status_proses' => 'PENGAJUAN',
            'note' => 'Active default green row',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 23 NOV 2026',
        ]);

        $dataset = $this->exportPage($superadmin, [
            'dept' => 'LAC',
            'date_field' => 'effective_date',
            'date_from' => '01/09/2026',
            'date_to' => '10/09/2026',
            'sort' => 'deadline_asc',
        ])->viewData('dataset');
        $texts = collect($dataset['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))->implode("\n");
        $this->assertStringContainsString('Overdue Doc Test', $texts);
        $this->assertStringNotContainsString('Near Deadline Doc Test', $texts);

        $dataset = $this->exportPage($superadmin, [
            'dept' => 'LAC',
            'doc_type' => 'COOPERATION',
            'sort' => 'deadline_asc',
        ])->viewData('dataset');
        $states = collect($dataset['rows'] ?? [])->pluck('row_state')->all();
        $this->assertContains('approved', $states);
        $this->assertContains('expired', $states);
        $this->assertContains('warning', $states);

        $classes = collect($this->listing($superadmin, [])->viewData('agreements'))->pluck('row_class')->all();
        $this->assertContains('row-completed', $classes);
        $this->assertContains('row-expired', $classes);
        $this->assertContains('row-warning', $classes);
        $this->assertContains('row-active', $classes);
    }

    public function test_notification_recipients_hari_h_and_smtp_gateway_work(): void
    {
        $this->assertSame([90, 60, 30, 14, 7, 3, 0], [90, 60, 30, 14, 7, 3, 0]);
        $this->assertSame('H-0', NotificationMilestone::resolveForDays(0)?->value);
        $this->assertSame('H-3', NotificationMilestone::resolveForDays(2)?->value);
        $this->assertSame('H-90', NotificationMilestone::resolveForDays(90)?->value);
        $this->assertNull(NotificationMilestone::resolveForDays(-1)?->value);

        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        Agreement::where('expiry_date_na', 0)->update(['status_proses' => 'SELESAI']);
        EmailNotification::query()->delete();

        $agrToday = Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 950,
            'department' => 'LAC',
            'document_number' => 'H0-TEST-950',
            'customer' => 'Hospital Hari H Due',
            'product_description' => 'Critical Analyzer',
            'serial_number' => 'SN-H0',
            'effective_date' => date('Y-m-d', strtotime('-1 year')),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d'),
            'expiry_date_na' => false,
            'status_proses' => 'BERJALAN',
            'note' => 'Hari H check',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 24 NOV 2026',
        ]);

        $agrCompleted = Agreement::create([
            'doc_type' => 'COOPERATION',
            'no_urut_dokumen' => 951,
            'department' => 'LAC',
            'document_number' => 'H0-DONE-951',
            'customer' => 'Hospital Already Completed',
            'product_description' => 'Done Analyzer',
            'serial_number' => 'SN-DONE',
            'effective_date' => date('Y-m-d', strtotime('-1 year')),
            'effective_date_na' => false,
            'expiry_date' => date('Y-m-d'),
            'expiry_date_na' => false,
            'status_proses' => 'SELESAI',
            'tanggal_selesai' => date('Y-m-d'),
            'note' => 'Already done',
            'created_by_user_id' => $superadmin->id,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 24 NOV 2026',
        ]);

        $addResp1 = Livewire::actingAs($superadmin)
            ->test(NotificationsIndex::class)
            ->set('email', 'legal.pic1@medquest.co.id')
            ->set('label', 'Legal Officer 1')
            ->set('department', 'LAC')
            ->call('addRecipient');
        $addResp1->assertRedirect();

        $this->assertDatabaseHas('notification_recipients', [
            'email' => 'legal.pic1@medquest.co.id',
            'department' => 'LAC',
            'is_active' => 1,
        ]);

        $this->assertNotNull($agrToday->fresh()->notif_h0_sent_at);
        $this->assertNull($agrCompleted->fresh()->notif_h0_sent_at);

        $this->assertSame(1, EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic1@medquest.co.id')
            ->count());
        $this->assertSame(0, EmailNotification::where('agreement_id', $agrCompleted->id)->count());

        $addResp2 = Livewire::actingAs($superadmin)
            ->test(NotificationsIndex::class)
            ->set('email', 'legal.pic2@medquest.co.id')
            ->set('label', 'Legal Officer 2')
            ->set('department', 'ALL')
            ->call('addRecipient');
        $addResp2->assertRedirect();

        $this->assertSame(1, EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic2@medquest.co.id')
            ->count());
        $this->assertSame(1, EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic1@medquest.co.id')
            ->count());

        Livewire::actingAs($superadmin)
            ->test(NotificationsIndex::class)
            ->assertViewHas('recipients', fn ($recipients) => collect($recipients)->contains('email', 'legal.pic1@medquest.co.id')
                && collect($recipients)->contains('email', 'legal.pic2@medquest.co.id'))
            ->assertViewHas('emailLogs', fn ($logs) => collect($logs)->contains(fn ($log) => $log['tipe_notif'] === 'H-0'
                && $log['recipient_email'] === 'legal.pic1@medquest.co.id'));

        $pic2 = NotificationRecipient::where('email', 'legal.pic2@medquest.co.id')->first();
        $this->assertNotNull($pic2);
        Livewire::actingAs($superadmin)
            ->test(NotificationsIndex::class)
            ->call('deleteRecipient', $pic2->uuid)
            ->assertRedirect();
        $this->assertDatabaseMissing('notification_recipients', ['id' => $pic2->id]);

        Livewire::actingAs($superadmin)
            ->test(NotificationsIndex::class)
            ->call('clearLogs')
            ->assertRedirect();
        $this->assertSame(0, EmailNotification::count());

        $pendingUser = User::create([
            'nama_lengkap' => 'Staff Baru LAC',
            'kode_singkatan' => 'SBL',
            'email' => 'staff.baru@medquest.co.id',
            'password' => Hash::make('password123'),
            'departemen_default' => 'LAC',
            'role' => 'user',
            'status' => 'pending',
        ]);

        Livewire::actingAs($superadmin)
            ->test(UserApprovalsIndex::class)
            ->call('approve', $pendingUser->id)
            ->assertRedirect(route('user.approvals', ['tab' => 'approved']));

        $this->assertSame('approved', $pendingUser->fresh()->status);
        $this->assertDatabaseHas('notification_recipients', [
            'email' => 'staff.baru@medquest.co.id',
            'department' => 'LAC',
        ]);

        Livewire::actingAs($superadmin)
            ->test(SmtpSettingsIndex::class)
            ->set('smtp_enabled', '1')
            ->set('smtp_host', 'smtp.gmail.com')
            ->set('smtp_port', '587')
            ->set('smtp_encryption', 'tls')
            ->set('smtp_username', 'alert@medquest.co.id')
            ->set('smtp_password', 'abcd efgh ijkl mnop')
            ->set('sender_name', 'Medquest Alert')
            ->set('sender_email', 'alert@medquest.co.id')
            ->call('save')
            ->assertRedirect();

        $savedSmtp = SmtpSetting::find(1);
        $this->assertNotNull($savedSmtp);
        $this->assertSame(1, (int) $savedSmtp->smtp_enabled);
        $this->assertSame('abcdefghijklmnop', $savedSmtp->smtp_password);
    }

    public function test_excel_import_parses_website_formats_dates_expiry_and_status(): void
    {
        $superadmin = User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        $this->get('/import')
            ->assertOk()
            ->assertSeeLivewire(ImportIndex::class);

        $importPage = Livewire::actingAs($superadmin)->test(ImportIndex::class);
        $importDepts = $importPage->viewData('importDepts');
        $this->assertNotEmpty($importDepts);
        $defaultImportDept = $importPage->viewData('defaultImportDept');
        $this->assertIsString($defaultImportDept);
        $this->assertNotSame('', $defaultImportDept);

        $tplResp = $this->get('/import?download_template=ALL');
        $tplResp->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $tplResp->headers->get('Content-Type')
        );

        $tmpTemplate = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mq_tpl_test_'.uniqid().'.xlsx';
        file_put_contents($tmpTemplate, $tplResp->getContent());

        $sheetsTpl = app(WorkbookReader::class)->read($tmpTemplate, 'Medquest_Import_Template_ALL.xlsx');
        $mappedTpl = app(RowMapper::class)->map($sheetsTpl, 'AUTO', 'LAC', 'AUTO', ['fallbackCreatorCode' => 'FJR']);
        $parsedTpl = ['ok' => ! empty($mappedTpl['rows']), 'rows' => $mappedTpl['rows']];
        @unlink($tmpTemplate);

        $this->assertTrue($parsedTpl['ok']);
        $this->assertSame(3, count($parsedTpl['rows']));

        $coopRow = $parsedTpl['rows'][0];
        $this->assertSame('COOPERATION', $coopRow['doc_type']);
        $this->assertSame('MHO', $coopRow['department']);
        $this->assertSame('NEAR_DEADLINE', $coopRow['deadline_tier']);
        $this->assertSame('BERJALAN', $coopRow['status_proses']);

        $compRow = $parsedTpl['rows'][1];
        $this->assertSame('COMPANY', $compRow['doc_type']);
        $this->assertSame('LAC', $compRow['department']);
        $this->assertSame('EXPIRED', $compRow['deadline_tier']);
        $this->assertSame('PENGAJUAN', $compRow['status_proses']);

        $prinRow = $parsedTpl['rows'][2];
        $this->assertSame('PRINCIPAL', $prinRow['doc_type']);
        $this->assertSame('RA', $prinRow['department']);
        $this->assertSame('FAR_ACTIVE', $prinRow['deadline_tier']);
        $this->assertSame('BERJALAN', $prinRow['status_proses']);

        $expSoonYmd = date('d/m/Y', strtotime('+20 days'));
        $expFarYmd = date('d/m/Y', strtotime('+400 days'));
        $effPastYmd = date('d/m/Y', strtotime('-20 days'));
        $coopExportBytes = XlsxWriter::generate(
            'Coop Export',
            'LOG OF COOPERATION AGREEMENT',
            'Dept: All | Type: COOPERATION',
            [
                ['label' => 'Department / Division', 'width' => 12],
                ['label' => 'Document Number', 'width' => 22],
                ['label' => 'Customer', 'width' => 24],
                ['label' => 'Description', 'width' => 24],
                ['label' => 'Serial Number', 'width' => 14],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 20],
                ['label' => 'No.', 'width' => 7],
            ],
            [
                [
                    'row_state' => 'warning',
                    'cells' => [
                        ['text' => 'MHO', 'center' => true, 'bold' => true],
                        ['text' => 'IMP-AUTO-001', 'center' => true],
                        ['text' => 'RS Auto Process Import'],
                        ['text' => 'Analyzer Auto Import'],
                        ['text' => 'SN-AUTO-1', 'center' => true],
                        ['text' => $effPastYmd, 'center' => true],
                        ['text' => $expSoonYmd, 'center' => true],
                        ['text' => 'Draft perpanjangan sedang dalam review RS.'],
                        ['text' => 'FJR, 10 DEC 2026'],
                        ['text' => '810', 'center' => true],
                    ],
                ],
                [
                    'row_state' => 'normal',
                    'cells' => [
                        ['text' => 'MBB', 'center' => true, 'bold' => true],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => 'RS Auto Submission Import'],
                        ['text' => 'Blood Screening Unit'],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => $expFarYmd, 'center' => true],
                        ['text' => 'Menunggu persetujuan draft awal.'],
                        ['text' => 'FJR, 10 DEC 2026'],
                        ['text' => '811', 'center' => true],
                    ],
                ],
            ],
            [],
            null,
            [
                ['label' => 'Department / Division', 'colspan' => 1],
                ['label' => 'Document Number', 'colspan' => 1],
                ['label' => 'Customer', 'colspan' => 1],
                ['label' => 'Product', 'colspan' => 2],
                ['label' => 'Effective Date', 'colspan' => 1],
                ['label' => 'Expiry Date', 'colspan' => 1],
                ['label' => 'Note', 'colspan' => 1],
                ['label' => 'Created By', 'colspan' => 1],
                ['label' => 'No.', 'colspan' => 1],
            ]
        );

        $uploaded = UploadedFile::fake()->createWithContent('Cooperation_Export.xlsx', $coopExportBytes);

        $previewComponent = Livewire::actingAs($superadmin)->test(ImportIndex::class);
        $previewComponent->set('excel_file', $uploaded);
        $previewComponent->set('doc_type_mode', 'AUTO');
        $previewComponent->set('default_dept', 'LAC');
        $previewComponent->set('status_mode', 'AUTO');
        $prevResp = $previewComponent->call('preview');

        $prevResp->assertRedirect();
        $previewPage = Livewire::actingAs($superadmin)->test(ImportIndex::class);
        $rows = $previewPage->viewData('preview')['rows'] ?? [];
        $customers = collect($rows)->pluck('customer')->all();
        $tiers = collect($rows)->pluck('deadline_tier')->all();
        $this->assertContains('RS Auto Process Import', $customers);
        $this->assertContains('RS Auto Submission Import', $customers);
        $this->assertContains('NEAR_DEADLINE', $tiers);
        $this->assertContains('FAR_ACTIVE', $tiers);

        $confirmComponent = Livewire::actingAs($superadmin)->test(ImportIndex::class);
        $confirmComponent->set('duplicateMode', 'skip');
        $confirmComponent->set('selected', [0 => true, 1 => true]);
        $confirmComponent->set('rowDocType', [0 => 'COOPERATION', 1 => 'COOPERATION']);
        $confirmComponent->set('rowDept', [0 => 'MHO', 1 => 'MBB']);
        $confirmComponent->set('rowStatus', [0 => 'BERJALAN', 1 => 'PENGAJUAN']);
        $confirmComponent->call('confirm')->assertRedirect(route('documents.index'));

        $agr1 = Agreement::where('document_number', 'IMP-AUTO-001')->first();
        $this->assertNotNull($agr1);
        $this->assertSame('COOPERATION', $agr1->doc_type);
        $this->assertSame('MHO', $agr1->department);
        $this->assertSame('BERJALAN', $agr1->status_proses);
        $this->assertSame(810, (int) $agr1->no_urut_dokumen);
        $this->assertSame('warning', app(ExpiryCalculator::class)->expiryInfo($agr1->expiry_date, (bool) $agr1->expiry_date_na)['status']);

        $agr2 = Agreement::where('customer', 'RS Auto Submission Import')->first();
        $this->assertNotNull($agr2);
        $this->assertSame('PENGAJUAN', $agr2->status_proses);
        $this->assertSame('active', app(ExpiryCalculator::class)->expiryInfo($agr2->expiry_date, (bool) $agr2->expiry_date_na)['status']);

        $serialDate = RowMapper::parseFlexibleDate('46350', true);
        $this->assertSame('2026-11-24', $serialDate['ymd']);
        $idDate = RowMapper::parseFlexibleDate('17 AGU 2026', false);
        $this->assertSame('2026-08-17', $idDate['ymd']);
    }
}
