<?php

namespace Tests\Feature;

use App\Services\Export\DeadlineReport;
use Tests\TestCase;

class DeadlineReportTest extends TestCase
{
    public function test_deadline_report_builds_expected_columns_title_filename_and_rows(): void
    {
        $items = [
            [
                'id' => 10,
                'department' => 'MHO',
                'company_name' => 'Medquest Jaya Global',
                'customer' => 'RSUPN Cipto',
                'document_title' => 'Title',
                'product_description' => 'Analyzer',
                'issued_by' => 'Issuer',
                'document_number' => '015/PKS/2026',
                'expiry_date' => date('Y-m-d', strtotime('+5 days')),
                'status_proses' => 'BERJALAN',
                'created_by_log' => 'ADM, 15 JAN 2026',
                'created_by_code' => 'ADM',
                'sisa_hari' => 5,
            ],
        ];

        $report = app(DeadlineReport::class)->build($items, [
            'selectedDept' => 'MHO',
            'selectedCompany' => 'ALL',
            'dateRangeText' => '',
        ]);

        $this->assertSame('DEADLINE MONITORING (H-90 TO H-0)', $report['title']);
        $this->assertSame('Deadline Monitoring', $report['sheet_title']);
        $this->assertStringStartsWith('Medquest_Deadlines_MHO_', $report['filename']);
        $this->assertCount(9, $report['columns']);
        $this->assertSame('Days Left', $report['columns'][6]['label']);
        $this->assertCount(1, $report['rows']);
        $this->assertSame('MHO', $report['rows'][0]['cells'][1]['text']);
        $this->assertSame('RSUPN Cipto'."\n".'Analyzer', $report['rows'][0]['cells'][3]['text']);
        $this->assertSame('5 Days Left', $report['rows'][0]['cells'][6]['text']);
        $this->assertNotSame('', $report['form_meta']['doc_no']);
        $this->assertStringContainsString('DL', $report['form_meta']['doc_no']);
    }

    public function test_default_filters_work_when_omitted(): void
    {
        $report = app(DeadlineReport::class)->build([]);

        $this->assertSame('DEADLINE MONITORING (H-90 TO H-0)', $report['title']);
        $this->assertSame([], $report['rows']);
        $this->assertStringStartsWith('Medquest_Deadlines_ALL_', $report['filename']);
    }
}
