<?php

namespace Tests\Feature;

use App\Services\Import\RowMapper;
use App\Services\Import\TemplateBuilder;
use App\Services\Import\WorkbookReader;
use Tests\TestCase;

class ImportTemplateAndReaderTest extends TestCase
{
    public function test_template_builder_generates_all_types_with_expected_headers_and_filename(): void
    {
        $builder = app(TemplateBuilder::class);
        $this->assertSame('Medquest_Import_Template_ALL.xlsx', $builder->filename('all'));
        $this->assertSame('Medquest_Import_Template_DRAFTING_REVIEW.xlsx', $builder->filename('drafting_review'));

        foreach (['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'] as $type) {
            $binary = $builder->generate($type, 'TST');
            $this->assertNotSame('', $binary);
            $path = '/tmp/opencode/template_'.$type.'.xlsx';
            file_put_contents($path, $binary);

            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path) === true);
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertIsString($sheet);
            $this->assertStringContainsString('Document', $sheet);
            $zip->close();
        }
    }

    public function test_reader_reads_xlsx_and_csv_into_mappable_rows(): void
    {
        $builder = app(TemplateBuilder::class);
        $path = '/tmp/opencode/reader_template.xlsx';
        file_put_contents($path, $builder->generate('COOPERATION', 'TST'));

        $sheets = app(WorkbookReader::class)->read($path, 'Medquest_Import_Template_COOPERATION.xlsx');
        $this->assertNotEmpty($sheets);
        $this->assertArrayHasKey('rows', $sheets[0]);
        $this->assertArrayHasKey('date_cells', $sheets[0]);

        $mapped = app(RowMapper::class)->map($sheets, 'AUTO', 'LAC', 'AUTO');
        $this->assertNotEmpty($mapped['rows']);

        $csvPath = '/tmp/opencode/reader_sample.csv';
        file_put_contents($csvPath, "No.,Doc Type,Dept,Document Number,Customer,Product Description,Expiry Date,Status\n1,COOPERATION,MHO,C-1,RS A,Produk,20/02/2026,On Process\n");
        $csvSheets = app(WorkbookReader::class)->read($csvPath, 'sample.csv');
        $csvMapped = app(RowMapper::class)->map($csvSheets, 'AUTO', 'LAC', 'AUTO');
        $this->assertCount(1, $csvMapped['rows']);
        $this->assertSame('RS A', $csvMapped['rows'][0]['customer']);
        $this->assertSame('2026-02-20', $csvMapped['rows'][0]['expiry_date']);
    }
}
