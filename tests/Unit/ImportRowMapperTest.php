<?php

namespace Tests\Unit;

use App\Services\Import\RowMapper;
use PHPUnit\Framework\TestCase;

class ImportRowMapperTest extends TestCase
{
    public function test_maps_legacy_website_rows_dates_and_status(): void
    {
        $rows = [
            ['No.', 'Doc Type', 'Dept', 'Document Number', 'Customer', 'Product', 'Effective Date', 'Expiry Date', 'Status', 'Note'],
            ['1', 'COOPERATION', 'MHO', '015/PKS/RSCM/2026', 'RSUPN Cipto', 'Analyzer', '15/01/2026', '20/02/2026', 'On Process', 'note'],
            ['2', 'COMPANY', 'LAC', 'N/A', 'Sertifikat CDAKB', '', '12/01/2026', '10/01/2026', 'Completed', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            ['Legend: only fill required columns', '', '', '', '', '', '', '', '', ''],
        ];

        $result = app(RowMapper::class)->map($rows, 'AUTO', 'LAC', 'AUTO');

        $this->assertCount(2, $result['rows']);
        $this->assertSame([], $result['skipped']);
        $this->assertArrayHasKey('summary', $result);

        $first = $result['rows'][0];
        $this->assertSame('COOPERATION', $first['doc_type']);
        $this->assertSame('MHO', $first['department']);
        $this->assertSame('015/PKS/RSCM/2026', $first['document_number']);
        $this->assertSame('RSUPN Cipto', $first['customer']);
        $this->assertSame('2026-01-15', $first['effective_date']);
        $this->assertSame('2026-02-20', $first['expiry_date']);
        $this->assertSame('BERJALAN', $first['status_proses']);

        $second = $result['rows'][1];
        $this->assertSame('COMPANY', $second['doc_type']);
        $this->assertSame('SELESAI', $second['status_proses']);
        $this->assertNotNull($second['tanggal_selesai']);
    }

    public function test_maps_serial_dates_and_fixed_modes(): void
    {
        $rows = [
            ['No.', 'Doc Type', 'Dept', 'Document Number', 'Customer', 'Product', 'Effective Date', 'Expiry Date', 'Status'],
            ['1', 'PRINCIPAL', 'RA', 'PR-1', 'Cepheid', 'GeneXpert', 46037, 46068, ''],
        ];

        $result = app(RowMapper::class)->map($rows, 'COOPERATION', 'MHO', 'SELESAI');

        $row = $result['rows'][0];
        $this->assertSame('COOPERATION', $row['doc_type']);
        $this->assertSame('RA', $row['department']);
        $this->assertSame('2026-01-15', $row['effective_date']);
        $this->assertSame('2026-02-15', $row['expiry_date']);
        $this->assertSame('SELESAI', $row['status_proses']);
    }
}
