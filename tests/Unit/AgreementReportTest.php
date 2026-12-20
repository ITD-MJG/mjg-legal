<?php

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\User;
use App\Services\Export\AgreementReport;
use App\Services\Export\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgreementReportTest extends TestCase
{
    use RefreshDatabase;

    private function filtered(string $docType, array $rows, array $overrides = []): array
    {
        return array_merge([
            'filters' => [
                'selectedDept' => 'ALL',
                'selectedCompany' => 'Medquest Jaya Global',
                'selectedDocType' => $docType,
                'selectedProses' => 'ALL',
                'selectedStatus' => 'ALL',
                'selectedDateField' => 'expiry_date',
                'dateFrom' => '',
                'dateTo' => '',
                'searchQuery' => '',
            ],
            'dateFromYmd' => null,
            'dateToYmd' => null,
            'allMatchingAgreements' => $rows,
        ], $overrides);
    }

    private function row(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'doc_type' => 'COOPERATION',
            'status_proses' => 'BERJALAN',
            'no_urut_dokumen' => 731,
            'department' => 'MHO',
            'company_name' => 'Medquest Jaya Global',
            'document_number' => '015/PKS/2026',
            'document_title' => 'Title',
            'issued_by' => 'Issuer',
            'principal_name' => 'Principal',
            'customer' => 'RSUPN Cipto',
            'product_description' => 'Analyzer',
            'serial_number' => 'SN-1',
            'form_of_agreement' => 'PKS',
            'requested_date' => null,
            'review_sent_1' => null,
            'review_received_1' => null,
            'review_sent_2' => null,
            'review_received_2' => null,
            'approval_print_date' => null,
            'approval_signed_mjg_date' => null,
            'approval_sent_date' => null,
            'archived_lac_date' => null,
            'effective_date' => '2026-01-15',
            'effective_date_na' => 0,
            'expiry_date' => date('Y-m-d', strtotime('+20 days')),
            'expiry_date_na' => 0,
            'note' => 'Note text',
            'created_by_log' => 'ADM, 15 JAN 2026',
            'created_by_code' => 'ADM',
        ], $overrides);
    }

    public function test_cooperation_report_has_columns_header_groups_form_meta_and_row_states(): void
    {
        $user = new User;
        $rows = [
            $this->row(),
            $this->row(['id' => 2, 'doc_type' => 'COOPERATION', 'status_proses' => 'SELESAI', 'expiry_date' => date('Y-m-d', strtotime('-2 days'))]),
        ];

        $report = app(AgreementReport::class)->build($this->filtered('COOPERATION', $rows, [
            'filters' => [
                'selectedDept' => 'MHO',
                'selectedCompany' => 'Medquest Jaya Global',
                'selectedDocType' => 'COOPERATION',
                'selectedProses' => 'SELESAI',
                'selectedStatus' => 'ALL',
                'selectedDateField' => 'expiry_date',
                'dateFrom' => '',
                'dateTo' => '',
                'searchQuery' => '',
            ],
        ]), $user);

        $this->assertSame('LOG OF COOPERATION AGREEMENT - COMPLETED', $report['title']);
        $this->assertSame('Cooperation', $report['sheet_title']);
        $this->assertStringStartsWith('Medquest_Documents_MHO_COOPERATION_', $report['filename']);
        $this->assertSame('MJG-EXP-COOP-MHO-ACC-'.date('dmy'), $report['form_meta']['doc_no']);
        $this->assertSame('01', $report['form_meta']['revision_no']);
        $this->assertTrue($report['form_meta']['show_form_meta']);
        $this->assertCount(11, $report['columns']);
        $this->assertSame('Department / Division', $report['columns'][0]['label']);
        $this->assertCount(10, $report['header_groups']);
        $this->assertCount(2, $report['rows']);
        $this->assertSame('warning', $report['rows'][0]['row_state']);
        $this->assertSame('expired', $report['rows'][1]['row_state']);
        $this->assertSame('MHO', $report['rows'][0]['cells'][0]['text']);
        $this->assertSame('015/PKS/2026', $report['rows'][0]['cells'][2]['text']);
        $this->assertSame('15 JAN 2026', $report['rows'][0]['cells'][6]['text']);
    }

    public function test_principal_company_and_drafting_reports_and_xlsx_output(): void
    {
        $principal = app(AgreementReport::class)->build($this->filtered('PRINCIPAL', [$this->row(['doc_type' => 'PRINCIPAL'])]), new User);
        $this->assertSame('LOG OF PRINCIPAL DOCUMENT', $principal['title']);
        $this->assertSame('No.', $principal['columns'][0]['label']);
        $this->assertSame('Principal', $principal['columns'][7]['label']);
        $this->assertSame('Principal', $principal['rows'][0]['cells'][7]['text']);

        $company = app(AgreementReport::class)->build($this->filtered('COMPANY', [$this->row(['doc_type' => 'COMPANY'])]), new User);
        $this->assertSame('ORIGINAL COMPANY DOCUMENT', $company['title']);
        $this->assertSame('Company', $company['sheet_title']);

        $draftRows = [
            $this->row([
                'doc_type' => 'DRAFTING_REVIEW',
                'status_proses' => 'CANCELED',
                'expiry_date' => null,
                'expiry_date_na' => 1,
                'document_number' => '',
                'requested_date' => '2026-01-15',
                'review_sent_2' => "2026-01-28\n2026-01-31",
            ]),
        ];
        $drafting = app(AgreementReport::class)->build($this->filtered('DRAFTING_REVIEW', $draftRows, [
            'filters' => [
                'selectedDept' => 'ALL',
                'selectedCompany' => 'Other Company',
                'selectedDocType' => 'DRAFTING_REVIEW',
                'selectedProses' => 'ALL',
                'selectedStatus' => 'ALL',
                'selectedDateField' => 'expiry_date',
                'dateFrom' => '',
                'dateTo' => '',
                'searchQuery' => '',
            ],
        ]), new User);
        $this->assertSame('LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS', $drafting['title']);
        $this->assertSame('MJG-FOR-LAC.12-001-02', $drafting['form_meta']['doc_no']);
        $this->assertSame('19 MAY 2022', $drafting['form_meta']['effective_date']);
        $this->assertSame('00', $drafting['form_meta']['revision_no']);
        $this->assertFalse($drafting['form_meta']['show_form_meta']);
        $this->assertCount(15, $drafting['columns']);
        $this->assertCount(8, $drafting['header_groups']);
        $this->assertSame('canceled', $drafting['rows'][0]['row_state']);
        $this->assertSame('Pending (Bu Fajar)', $drafting['rows'][0]['cells'][6]['text']);
        $this->assertSame('15 JAN 2026', $drafting['rows'][0]['cells'][0]['text']);
        $this->assertStringContainsString('28 JAN 2026', $drafting['rows'][0]['cells'][9]['text']);

        $xlsx = XlsxWriter::generate(
            $principal['sheet_title'],
            $principal['title'],
            $principal['subtitle'],
            $principal['columns'],
            $principal['rows'],
            $principal['form_meta'],
            public_path('assets/img/logo_medquest.png'),
            $principal['header_groups']
        );
        $path = '/tmp/opencode/report_test.xlsx';
        file_put_contents($path, $xlsx);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $this->assertIsString($zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertIsString($zip->getFromName('xl/media/image1.png'));
        $this->assertStringContainsString('LOG OF PRINCIPAL DOCUMENT', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
    }
    public function test_report_titles_read_from_document_types_table(): void
    {
        DocumentType::where('code', DocumentType::COOPERATION)
            ->update(['title' => 'RENAMED COOPERATION TITLE']);
        DocumentType::create(['code' => 'LICENSE', 'title' => 'LICENSE AGREEMENT', 'is_active' => true]);

        $cooperation = app(AgreementReport::class)->build(
            $this->filtered('COOPERATION', [$this->row()]),
            new User
        );
        $this->assertSame('RENAMED COOPERATION TITLE', $cooperation['title']);

        $custom = app(AgreementReport::class)->build(
            $this->filtered('LICENSE', [$this->row(['doc_type' => 'LICENSE'])]),
            new User
        );
        $this->assertSame('LICENSE AGREEMENT', $custom['title']);
    }

}
