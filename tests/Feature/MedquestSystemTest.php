<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MedquestSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_and_register_pages_render_cleanly(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'))
            ->assertDontSee('Create New Account')
            ->assertDontSee('e.g. FJR');

        $this->get('/register')->assertRedirect();
    }

    public function test_superadmin_login_and_all_dashboard_pages_work(): void
    {
        $loginResp = $this->post('/login', [
            'identitas' => 'ITD',
            'password'  => 'medquest123',
        ]);
        $loginResp->assertRedirect();

        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('filters.selectedDept', fn ($dept) => in_array($dept, ['ALL', ''], true))
            ->where('counts', fn ($counts) => isset($counts['countProsesAll'], $counts['countPengajuan'], $counts['countBerjalan'], $counts['countSelesai']))
            ->where('stats', fn ($stats) => isset($stats['statTotal'], $stats['statSafe'], $stats['statDeadline'], $stats['statUrgent'], $stats['statExpired']))
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'UDD PMI Kota Surabaya'))
        );

        $this->get('/agreements?sort=newest&doc_type=ALL')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('filters.selectedSort', 'newest')
            ->where('filters.selectedDocType', 'ALL')
            ->where('agreements', fn ($rows) => collect($rows)->isNotEmpty()
                && collect($rows)->every(fn ($row) => array_key_exists('document_number', $row) && array_key_exists('status_label', $row)))
        );

        $this->get('/create')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Create')
            ->where('allowedDocTypes', fn ($types) => collect($types)->contains('COOPERATION'))
            ->where('selectedDocType', fn ($type) => in_array($type, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true))
        );

        $this->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->component('Notifications/Index')
            ->has('upcomingH')
            ->has('emailLogs')
            ->has('recipients')
        );

        $this->get('/smtp-settings')->assertInertia(fn (Assert $page) => $page
            ->component('Smtp/Settings')
            ->has('smtp')
            ->has('smtpStatus')
        );

        $this->get('/user-approvals')->assertInertia(fn (Assert $page) => $page
            ->component('UserApprovals/Index')
            ->has('usersList')
            ->has('allDepartments')
        );
    }

    public function test_artisan_deadline_notification_command_runs(): void
    {
        $this->artisan('medquest:notify-deadlines')->assertExitCode(0);
    }

    public function test_superadmin_sees_all_documents_while_user_sees_only_own_and_department_documents(): void
    {
        $userGa = \App\Models\User::create([
            'nama_lengkap'       => 'Ryan GA',
            'kode_singkatan'     => 'RYN',
            'email'              => 'ryan.ga@medquest.co.id',
            'password'           => \Illuminate\Support\Facades\Hash::make('password123'),
            'departemen_default' => 'GA',
            'role'               => 'user',
            'status'             => 'approved',
        ]);

        $userMho = \App\Models\User::create([
            'nama_lengkap'       => 'Budi MHO',
            'kode_singkatan'     => 'BDI',
            'email'              => 'budi.mho@medquest.co.id',
            'password'           => \Illuminate\Support\Facades\Hash::make('password123'),
            'departemen_default' => 'MHO',
            'role'               => 'user',
            'status'             => 'approved',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 801,
            'department'          => 'GA',
            'document_number'     => 'DOC-GA-801',
            'customer'            => 'Vendor Gedung Khusus GA',
            'product_description' => 'Sewa Operasional Gedung',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-01-01',
            'effective_date_na'   => false,
            'expiry_date'         => '2027-01-01',
            'expiry_date_na'      => false,
            'note'                => 'N/A',
            'created_by_user_id'  => $userGa->id,
            'created_by_code'     => 'RYN',
            'created_by_log'      => 'RYN, 09 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 802,
            'department'          => 'MHO',
            'document_number'     => 'DOC-MHO-802',
            'customer'            => 'RS Khusus Onkologi MHO',
            'product_description' => 'Alat Medis MHO',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-01-01',
            'effective_date_na'   => false,
            'expiry_date'         => '2027-01-01',
            'expiry_date_na'      => false,
            'note'                => 'N/A',
            'created_by_user_id'  => $userMho->id,
            'created_by_code'     => 'BDI',
            'created_by_log'      => 'BDI, 09 NOV 2026',
        ]);

        $this->actingAs($userGa);
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'Vendor Gedung Khusus GA')
                && collect($rows)->doesntContain('customer', 'RS Khusus Onkologi MHO'))
        );

        $this->actingAs($userMho);
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'RS Khusus Onkologi MHO')
                && collect($rows)->contains('customer', 'RSUP Dr. Sardjito Yogyakarta')
                && collect($rows)->doesntContain('customer', 'Vendor Gedung Khusus GA'))
        );

        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->actingAs($superadmin);
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'Vendor Gedung Khusus GA')
                && collect($rows)->contains('customer', 'RS Khusus Onkologi MHO')
                && collect($rows)->contains('customer', 'UDD PMI Kota Surabaya'))
        );

        $this->post('/user-approvals/' . $userGa->id . '/departments', [
            'departments' => ['GA', 'MHO'],
        ])->assertRedirect();
        $this->assertStringContainsString('GA', (string) $userGa->fresh()->allowed_departments);
        $this->assertStringContainsString('MHO', (string) $userGa->fresh()->allowed_departments);

        $this->actingAs($userGa->fresh());
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'Vendor Gedung Khusus GA')
                && collect($rows)->contains('customer', 'RS Khusus Onkologi MHO')
                && collect($rows)->doesntContain('customer', 'UDD PMI Kota Surabaya'))
        );

        $this->actingAs($superadmin);
        $this->post('/user-approvals/' . $userGa->id . '/role', [
            'new_role' => 'admin',
        ])->assertRedirect();
        $this->assertSame('admin', $userGa->fresh()->role);
        $this->assertSame('ALL', $userGa->fresh()->departemen_default);

        $this->actingAs($userGa->fresh());
        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'Vendor Gedung Khusus GA')
                && collect($rows)->contains('customer', 'RS Khusus Onkologi MHO')
                && collect($rows)->contains('customer', 'UDD PMI Kota Surabaya'))
        );

        $idsToDelete = \App\Models\Agreement::whereIn('document_number', ['DOC-GA-801', 'DOC-MHO-802'])->pluck('id')->all();
        $this->assertCount(2, $idsToDelete);

        $this->post('/agreements', [
            'action'        => 'bulk_delete',
            'agreement_ids' => $idsToDelete,
        ])->assertRedirect();

        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->doesntContain('customer', 'Vendor Gedung Khusus GA')
                && collect($rows)->doesntContain('customer', 'RS Khusus Onkologi MHO')
                && collect($rows)->contains('customer', 'UDD PMI Kota Surabaya'))
        );

        $targetAgr = \App\Models\Agreement::where('customer', 'UDD PMI Kota Surabaya')->first();
        $this->assertNotNull($targetAgr);

        $this->post('/agreements', [
            'action'         => 'update_process_status',
            'agreement_id'   => $targetAgr->id,
            'status_proses'  => 'BERJALAN',
        ])->assertRedirect();

        $this->assertSame('BERJALAN', $targetAgr->fresh()->status_proses);

        $editResp = $this->post('/edit/' . $targetAgr->id, [
            'department'          => $targetAgr->department,
            'status_proses'       => 'BERJALAN',
            'no_urut_dokumen'     => $targetAgr->no_urut_dokumen,
            'document_number'     => $targetAgr->document_number,
            'customer'            => $targetAgr->customer,
            'product_description' => $targetAgr->product_description,
            'serial_number'       => $targetAgr->serial_number,
            'expiry_date'         => $targetAgr->expiry_date,
            'note'                => $targetAgr->note,
            'created_by_log'      => $targetAgr->created_by_log,
        ]);
        $editResp->assertRedirect();
        $this->get($editResp->headers->get('Location'))->assertStatus(200);

        $this->post('/agreements', [
            'action'          => 'update_process_status',
            'agreement_id'    => $targetAgr->id,
            'status_proses'   => 'SELESAI',
            'tanggal_selesai' => '2026-11-16',
            'catatan_status'  => 'Dokumen selesai diparaf',
        ])->assertRedirect();

        $this->assertSame('SELESAI', $targetAgr->fresh()->status_proses);
        $this->assertSame('2026-11-16', $targetAgr->fresh()->tanggal_selesai);
    }

    public function test_expiry_and_process_status_labels_are_fully_english(): void
    {
        $this->assertSame('EXPIRED (9d ago)', get_expiry_info(date('Y-m-d', strtotime('-9 days')))['short_label']);
        $this->assertSame('13 Days Left', get_expiry_info(date('Y-m-d', strtotime('+13 days')))['short_label']);
        $this->assertSame('Active (358 days)', get_expiry_info(date('Y-m-d', strtotime('+358 days')))['short_label']);
        $this->assertSame('Submission', get_process_status_meta('PENGAJUAN')['label']);
        $this->assertSame('In Progress', get_process_status_meta('BERJALAN')['label']);
        $this->assertSame('Completed', get_process_status_meta('SELESAI')['label']);

        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 901,
            'department'          => 'LAC',
            'document_number'     => 'DOC-EN-901',
            'customer'            => 'English Label Expired Test',
            'product_description' => 'Test Product 1',
            'serial_number'       => 'N/A',
            'effective_date'      => date('Y-m-d', strtotime('-30 days')),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('-9 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'BERJALAN',
            'note'                => 'N/A',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 17 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 902,
            'department'          => 'LAC',
            'document_number'     => 'DOC-EN-902',
            'customer'            => 'English Label Soon Test',
            'product_description' => 'Test Product 2',
            'serial_number'       => 'N/A',
            'effective_date'      => date('Y-m-d', strtotime('-10 days')),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+13 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'SELESAI',
            'tanggal_selesai'     => date('Y-m-d'),
            'note'                => 'N/A',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 17 NOV 2026',
        ]);

        $this->get('/agreements?dept=LAC&sort=newest')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', function ($rows) {
                $expired = collect($rows)->firstWhere('document_number', 'DOC-EN-901');
                $soon = collect($rows)->firstWhere('document_number', 'DOC-EN-902');
                return $expired !== null
                    && $soon !== null
                    && $expired['expiry_info']['short_label'] === 'EXPIRED (9d ago)'
                    && $expired['status_label'] === 'In Progress'
                    && $soon['expiry_info']['short_label'] === '13 Days Left'
                    && $soon['status_label'] === 'Completed'
                    && !str_contains(json_encode($rows), 'hr lalu')
                    && !str_contains(json_encode($rows), 'Sedang Berjalan')
                    && !str_contains(json_encode($rows), 'Sudah Selesai');
            })
        );
    }

    public function test_dd_mm_yyyy_dates_are_parsed_and_rendered_properly(): void
    {
        $this->assertSame('2026-11-25', parse_date_medquest('25/11/2026'));
        $this->assertSame('2026-11-25', parse_date_medquest('2026-11-25'));
        $this->assertNull(parse_date_medquest('31/02/2026'));
        $this->assertSame('25/11/2026', format_date_input_medquest('2026-11-25'));

        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        $this->post('/create', [
            'doc_type'            => 'COOPERATION',
            'department'          => 'LAC',
            'document_number'     => 'DMY-001',
            'customer'            => 'Hospital DMY',
            'product_description' => 'DMY Device',
            'tanggal_input'       => '17/11/2026',
            'effective_date'      => '01/11/2026',
            'expiry_date'         => '25/12/2026',
            'status_proses'       => 'SELESAI',
            'tanggal_selesai'     => '18/11/2026',
        ])->assertRedirect();

        $agr = \App\Models\Agreement::where('document_number', 'DMY-001')->first();
        $this->assertNotNull($agr);
        $this->assertSame('2026-11-01', $agr->effective_date);
        $this->assertSame('2026-12-25', $agr->expiry_date);
        $this->assertSame('2026-11-18', $agr->tanggal_selesai);

        $this->get('/edit/' . $agr->id)->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Edit')
            ->where('id', $agr->id)
            ->where('agr.effective_date_input', '01/11/2026')
            ->where('agr.expiry_date_input', '25/12/2026')
            ->where('agr.tanggal_selesai_input', '18/11/2026')
        );
    }

    public function test_export_documents_page_and_xlsx_download_match_table_layout_and_scope(): void
    {
        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 910,
            'department'          => 'LAC',
            'document_number'     => 'EXP-LAC-910',
            'customer'            => 'RS Medquest Export Test',
            'product_description' => 'Ventilator Pro',
            'serial_number'       => 'SN-910',
            'effective_date'      => date('Y-m-d'),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+10 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'SELESAI',
            'tanggal_selesai'     => date('Y-m-d'),
            'note'                => 'Exported note row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 914,
            'department'          => 'LAC',
            'document_number'     => 'EXP-GRN-914',
            'customer'            => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-20',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'Active default green row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 911,
            'department'          => 'ITD',
            'document_number'     => 'EXP-ITD-911',
            'customer'            => 'ITD Secret Customer',
            'product_description' => 'Server Unit',
            'serial_number'       => 'SN-911',
            'effective_date'      => date('Y-m-d'),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'ITD note',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 914,
            'department'          => 'LAC',
            'document_number'     => 'EXP-GRN-914',
            'customer'            => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-20',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'Active default green row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', fn ($rows) => collect($rows)->contains('customer', 'RS Medquest Export Test'))
        );

        $todayDateMeta = strtoupper(date('d M Y'));
        $todayDocCode = date('dmy');
        $hasColumns = fn ($dataset, $expected) => collect($dataset['columns'] ?? [])
            ->pluck('label')->contains(fn ($label) => collect($expected)->contains(fn ($e) => str_contains((string) $label, $e)));
        $rowTexts = fn ($dataset) => collect($dataset['rows'] ?? [])
            ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))
            ->implode("\n");

        \App\Models\Agreement::create([
            'doc_type'            => 'COMPANY',
            'no_urut_dokumen'     => 185,
            'department'          => 'LAC',
            'document_title'      => 'Akta Pendirian PT Medquest',
            'document_number'     => 'AHU-0185',
            'issued_by'           => 'Notaris Putranto',
            'customer'            => 'PT Medquest Jaya Global',
            'product_description' => 'Akta Pendirian PT Medquest',
            'serial_number'       => 'N/A',
            'effective_date'      => '2025-10-01',
            'effective_date_na'   => false,
            'expiry_date'         => '2031-10-01',
            'expiry_date_na'      => false,
            'status_proses'       => 'SELESAI',
            'tanggal_selesai'     => '2025-10-01',
            'note'                => 'Original company record',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 01 OCT 2025',
        ]);

        $this->get('/export')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('dataset', function ($dataset) use ($todayDocCode, $todayDateMeta, $hasColumns, $rowTexts) {
                return $dataset['title'] === 'MEDQUEST LEGAL DOCUMENTS LIST'
                    && $dataset['form_meta']['doc_no'] === 'MJG-EXP-ALL-ALL-' . $todayDocCode
                    && str_contains($dataset['subtitle'], ': ' . $todayDateMeta)
                    && $hasColumns($dataset, ['Document Title / Customer', 'Detail', 'Status', 'Effective Date', 'Expiry Date', 'Created By'])
                    && str_contains($rowTexts($dataset), 'RS Medquest Export Test');
            })
        );

        $this->get('/export?doc_type=PRINCIPAL')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('dataset', function ($dataset) use ($todayDocCode, $hasColumns) {
                return $dataset['form_meta']['doc_no'] === 'MJG-EXP-PRIN-ALL-' . $todayDocCode
                    && $dataset['title'] === 'LOG OF PRINCIPAL DOCUMENT'
                    && $hasColumns($dataset, ['Document Title', 'Issued by', 'Principal']);
            })
        );

        $this->get('/export?doc_type=COMPANY&dept=LAC')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('dataset', function ($dataset) use ($todayDocCode, $hasColumns, $rowTexts) {
                $texts = $rowTexts($dataset);
                return $dataset['form_meta']['doc_no'] === 'MJG-EXP-COMP-LAC-' . $todayDocCode
                    && $dataset['title'] === 'ORIGINAL COMPANY DOCUMENT'
                    && $hasColumns($dataset, ['Document Title', 'Document No.', 'Issued by'])
                    && str_contains($texts, '185')
                    && str_contains($texts, 'Akta Pendirian PT Medquest')
                    && str_contains($texts, 'Notaris Putranto');
            })
        );

        $this->get('/export?doc_type=COOPERATION&dept=LAC&proses=SELESAI')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('dataset', function ($dataset) use ($todayDocCode, $hasColumns, $rowTexts) {
                $texts = $rowTexts($dataset);
                return $dataset['form_meta']['doc_no'] === 'MJG-EXP-COOP-LAC-ACC-' . $todayDocCode
                    && $dataset['title'] === 'LOG OF COOPERATION AGREEMENT - COMPLETED'
                    && $hasColumns($dataset, ['Department / Division', 'Document Number', 'Customer', 'Product', 'Description', 'Serial Number'])
                    && str_contains($texts, '910')
                    && str_contains($texts, 'RS Medquest Export Test');
            })
        );

        $this->get('/export?dataset=deadlines&dept=LAC')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('datasetMode', 'deadlines')
            ->where('dataset', function ($dataset) use ($todayDocCode, $rowTexts) {
                $texts = $rowTexts($dataset);
                return $dataset['form_meta']['doc_no'] === 'MJG-EXP-DL-LAC-' . $todayDocCode
                    && $dataset['title'] === 'DEADLINE MONITORING (H-90 TO H-0)'
                    && str_contains($texts, 'RS Medquest Export Test')
                    && !str_contains($texts, 'ITD Secret Customer');
            })
        );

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

        $regularUser = \App\Models\User::create([
            'nama_lengkap'       => 'Regular Scope Tester',
            'kode_singkatan'     => 'RST',
            'email'              => 'rst@medquest.co.id',
            'password'           => bcrypt('password'),
            'departemen_default' => 'LAC',
            'role'               => 'user',
            'status'             => 'approved',
        ]);
        $this->actingAs($regularUser);

        $this->get('/export')->assertInertia(fn (Assert $page) => $page
            ->component('Export/Index')
            ->where('dataset', function ($dataset) {
                $texts = collect($dataset['rows'] ?? [])
                    ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))->implode("\n");
                return str_contains($texts, 'RS Medquest Export Test')
                    && !str_contains($texts, 'ITD Secret Customer');
            })
        );

        $this->actingAs($superadmin);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 912,
            'department'          => 'LAC',
            'document_number'     => 'EXP-RED-912',
            'customer'            => 'Overdue Doc Test',
            'product_description' => 'Overdue Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-01',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('-5 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'Overdue row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 914,
            'department'          => 'LAC',
            'document_number'     => 'EXP-GRN-914',
            'customer'            => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-20',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'Active default green row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 913,
            'department'          => 'LAC',
            'document_number'     => 'EXP-YEL-913',
            'customer'            => 'Near Deadline Doc Test',
            'product_description' => 'Near Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-15',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+5 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'BERJALAN',
            'note'                => 'Near deadline row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 914,
            'department'          => 'LAC',
            'document_number'     => 'EXP-GRN-914',
            'customer'            => 'Active Default Green Doc Test',
            'product_description' => 'Active Item',
            'serial_number'       => 'N/A',
            'effective_date'      => '2026-09-20',
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d', strtotime('+200 days')),
            'expiry_date_na'      => false,
            'status_proses'       => 'PENGAJUAN',
            'note'                => 'Active default green row',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 23 NOV 2026',
        ]);

        $this->get('/export?dept=LAC&date_field=effective_date&date_from=01/09/2026&date_to=10/09/2026&sort=deadline_asc')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Export/Index')
                ->where('dataset', function ($dataset) {
                    $texts = collect($dataset['rows'] ?? [])
                        ->flatMap(fn ($row) => collect($row['cells'] ?? [])->pluck('text'))->implode("\n");
                    return str_contains($texts, 'Overdue Doc Test')
                        && !str_contains($texts, 'Near Deadline Doc Test');
                })
            );

        $this->get('/export?dept=LAC&doc_type=COOPERATION&sort=deadline_asc')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Export/Index')
                ->where('dataset', function ($dataset) {
                    $states = collect($dataset['rows'] ?? [])->pluck('row_state')->all();
                    return in_array('approved', $states, true)
                        && in_array('expired', $states, true)
                        && in_array('warning', $states, true);
                })
            );

        $this->get('/agreements')->assertInertia(fn (Assert $page) => $page
            ->component('Agreements/Index')
            ->where('agreements', function ($rows) {
                $classes = collect($rows)->pluck('row_class')->all();
                return in_array('row-completed', $classes, true)
                    && in_array('row-expired', $classes, true)
                    && in_array('row-warning', $classes, true)
                    && in_array('row-active', $classes, true);
            })
        );
    }

    public function test_notification_recipients_hari_h_and_smtp_gateway_work(): void
    {
        $this->assertSame([90, 60, 30, 14, 7, 3, 0], DEADLINE_MILESTONES);
        $this->assertSame('H-0', \App\Services\NotificationService::resolveDueMilestoneCode(0));
        $this->assertSame('H-3', \App\Services\NotificationService::resolveDueMilestoneCode(2));
        $this->assertSame('H-90', \App\Services\NotificationService::resolveDueMilestoneCode(90));
        $this->assertNull(\App\Services\NotificationService::resolveDueMilestoneCode(-1));

        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        \App\Models\Agreement::where('expiry_date_na', 0)->update(['status_proses' => 'SELESAI']);
        \App\Models\EmailNotification::query()->delete();

        $agrToday = \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 950,
            'department'          => 'LAC',
            'document_number'     => 'H0-TEST-950',
            'customer'            => 'Hospital Hari H Due',
            'product_description' => 'Critical Analyzer',
            'serial_number'       => 'SN-H0',
            'effective_date'      => date('Y-m-d', strtotime('-1 year')),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d'),
            'expiry_date_na'      => false,
            'status_proses'       => 'BERJALAN',
            'note'                => 'Hari H check',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 24 NOV 2026',
        ]);

        $agrCompleted = \App\Models\Agreement::create([
            'doc_type'            => 'COOPERATION',
            'no_urut_dokumen'     => 951,
            'department'          => 'LAC',
            'document_number'     => 'H0-DONE-951',
            'customer'            => 'Hospital Already Completed',
            'product_description' => 'Done Analyzer',
            'serial_number'       => 'SN-DONE',
            'effective_date'      => date('Y-m-d', strtotime('-1 year')),
            'effective_date_na'   => false,
            'expiry_date'         => date('Y-m-d'),
            'expiry_date_na'      => false,
            'status_proses'       => 'SELESAI',
            'tanggal_selesai'     => date('Y-m-d'),
            'note'                => 'Already done',
            'created_by_user_id'  => $superadmin->id,
            'created_by_code'     => 'FJR',
            'created_by_log'      => 'FJR, 24 NOV 2026',
        ]);

        $addResp1 = $this->post('/notifications/recipients', [
            'email'      => 'legal.pic1@medquest.co.id',
            'label'      => 'Legal Officer 1',
            'department' => 'LAC',
        ]);
        $addResp1->assertRedirect();

        $this->assertDatabaseHas('notification_recipients', [
            'email'      => 'legal.pic1@medquest.co.id',
            'department' => 'LAC',
            'is_active'  => 1,
        ]);

        $this->assertNotNull($agrToday->fresh()->notif_h0_sent_at);
        $this->assertNull($agrCompleted->fresh()->notif_h0_sent_at);

        $this->assertSame(1, \App\Models\EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic1@medquest.co.id')
            ->count());
        $this->assertSame(0, \App\Models\EmailNotification::where('agreement_id', $agrCompleted->id)->count());

        $addResp2 = $this->post('/notifications/recipients', [
            'email'      => 'legal.pic2@medquest.co.id',
            'label'      => 'Legal Officer 2',
            'department' => 'ALL',
        ]);
        $addResp2->assertRedirect();

        $this->assertSame(1, \App\Models\EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic2@medquest.co.id')
            ->count());
        $this->assertSame(1, \App\Models\EmailNotification::where('agreement_id', $agrToday->id)
            ->where('tipe_notif', 'H-0')
            ->where('recipient_email', 'legal.pic1@medquest.co.id')
            ->count());

        $this->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->component('Notifications/Index')
            ->where('recipients', fn ($recipients) => collect($recipients)->contains('email', 'legal.pic1@medquest.co.id')
                && collect($recipients)->contains('email', 'legal.pic2@medquest.co.id'))
            ->where('emailLogs', fn ($logs) => collect($logs)->contains(fn ($log) => $log['tipe_notif'] === 'H-0'
                && $log['recipient_email'] === 'legal.pic1@medquest.co.id'))
        );

        $pic2 = \App\Models\NotificationRecipient::where('email', 'legal.pic2@medquest.co.id')->first();
        $this->assertNotNull($pic2);
        $this->post('/notifications/recipients/' . $pic2->id . '/delete')->assertRedirect();
        $this->assertDatabaseMissing('notification_recipients', ['id' => $pic2->id]);

        $this->post('/notifications/clear-logs')->assertRedirect();
        $this->assertSame(0, \App\Models\EmailNotification::count());

        $pendingUser = \App\Models\User::create([
            'nama_lengkap'       => 'Staff Baru LAC',
            'kode_singkatan'     => 'SBL',
            'email'              => 'staff.baru@medquest.co.id',
            'password'           => \Illuminate\Support\Facades\Hash::make('password123'),
            'departemen_default' => 'LAC',
            'role'               => 'user',
            'status'             => 'pending',
        ]);

        $this->post('/user-approvals/' . $pendingUser->id . '/approve')->assertRedirect();

        $this->assertSame('approved', $pendingUser->fresh()->status);
        $this->assertDatabaseHas('notification_recipients', [
            'email'      => 'staff.baru@medquest.co.id',
            'department' => 'LAC',
        ]);

        $this->post('/smtp-settings/save', [
            'smtp_enabled'    => '1',
            'smtp_host'       => 'smtp.gmail.com',
            'smtp_port'       => '587',
            'smtp_encryption' => 'tls',
            'smtp_username'   => 'alert@medquest.co.id',
            'smtp_password'   => 'abcd efgh ijkl mnop',
            'sender_name'     => 'Medquest Alert',
            'sender_email'    => 'alert@medquest.co.id',
        ])->assertRedirect();

        $savedSmtp = \App\Models\SmtpSetting::find(1);
        $this->assertNotNull($savedSmtp);
        $this->assertSame(1, (int) $savedSmtp->smtp_enabled);
        $this->assertSame('abcdefghijklmnop', $savedSmtp->smtp_password);
    }

    public function test_excel_import_parses_website_formats_dates_expiry_and_status(): void
    {
        $superadmin = \App\Models\User::where('kode_singkatan', 'ITD')->first();
        $this->assertNotNull($superadmin);
        $this->actingAs($superadmin);

        $this->get('/import')->assertInertia(fn (Assert $page) => $page
            ->component('Import/Index')
            ->has('importDepts')
            ->where('defaultImportDept', fn ($dept) => is_string($dept) && $dept !== '')
        );

        $tplResp = $this->get('/import?download_template=ALL');
        $tplResp->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $tplResp->headers->get('Content-Type')
        );

        $tmpTemplate = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mq_tpl_test_' . uniqid() . '.xlsx';
        file_put_contents($tmpTemplate, $tplResp->getContent());

        $parsedTpl = \App\Services\XlsxImportService::parseFile($tmpTemplate, 'Medquest_Import_Template_ALL.xlsx', 'AUTO', 'LAC', 'AUTO', 'FJR');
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
        $coopExportBytes = \App\Services\XlsxExportService::generate(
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

        $tmpCoop = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mq_coop_imp_' . uniqid() . '.xlsx';
        file_put_contents($tmpCoop, $coopExportBytes);
        $uploaded = new \Illuminate\Http\UploadedFile(
            $tmpCoop,
            'Cooperation_Export.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $prevResp = $this->post('/import/preview', [
            'excel_file'    => $uploaded,
            'doc_type_mode' => 'AUTO',
            'default_dept'  => 'LAC',
            'status_mode'   => 'AUTO',
        ]);
        @unlink($tmpCoop);

        $prevResp->assertRedirect();
        $this->get('/import')->assertInertia(fn (Assert $page) => $page
            ->component('Import/Index')
            ->where('preview.rows', function ($rows) {
                $customers = collect($rows)->pluck('customer')->all();
                $tiers = collect($rows)->pluck('deadline_tier')->all();
                return in_array('RS Auto Process Import', $customers, true)
                    && in_array('RS Auto Submission Import', $customers, true)
                    && in_array('NEAR_DEADLINE', $tiers, true)
                    && in_array('FAR_ACTIVE', $tiers, true);
            })
        );

        $confirmResp = $this->post('/import/confirm', [
            'duplicate_mode' => 'skip',
            'selected_rows'  => [0, 1],
            'row_doc_type'   => [0 => 'COOPERATION', 1 => 'COOPERATION'],
            'row_department' => [0 => 'MHO', 1 => 'MBB'],
            'row_status'     => [0 => 'BERJALAN', 1 => 'PENGAJUAN'],
        ]);
        $confirmResp->assertRedirect();

        $agr1 = \App\Models\Agreement::where('document_number', 'IMP-AUTO-001')->first();
        $this->assertNotNull($agr1);
        $this->assertSame('COOPERATION', $agr1->doc_type);
        $this->assertSame('MHO', $agr1->department);
        $this->assertSame('BERJALAN', $agr1->status_proses);
        $this->assertSame(810, (int) $agr1->no_urut_dokumen);
        $this->assertSame('warning', get_expiry_info($agr1->expiry_date, $agr1->expiry_date_na)['status']);

        $agr2 = \App\Models\Agreement::where('customer', 'RS Auto Submission Import')->first();
        $this->assertNotNull($agr2);
        $this->assertSame('PENGAJUAN', $agr2->status_proses);
        $this->assertSame('active', get_expiry_info($agr2->expiry_date, $agr2->expiry_date_na)['status']);

        $serialDate = \App\Services\XlsxImportService::parseFlexibleDate('46350', true);
        $this->assertSame('2026-11-24', $serialDate['ymd']);
        $idDate = \App\Services\XlsxImportService::parseFlexibleDate('17 AGU 2026', false);
        $this->assertSame('2026-08-17', $idDate['ymd']);
    }
}
