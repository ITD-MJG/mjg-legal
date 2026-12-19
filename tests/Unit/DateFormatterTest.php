<?php

namespace Tests\Unit;

use App\Services\Agreements\DateFormatter;
use Tests\TestCase;

class DateFormatterTest extends TestCase
{
    public function test_it_parses_dd_mm_yyyy_iso_and_invalid_dates(): void
    {
        $f = new DateFormatter;

        $this->assertSame('2026-01-15', $f->parse('15/01/2026'));
        $this->assertSame('2026-02-01', $f->parse('1/2/2026'));
        $this->assertNull($f->parse('31/02/2026'));
        $this->assertSame('2026-01-15', $f->parse('2026-01-15'));
        $this->assertNull($f->parse(''));
        $this->assertNull($f->parse('N/A'));
        $this->assertNull($f->parse('0000-00-00'));
    }

    public function test_it_formats_input_display_and_stamps(): void
    {
        $f = new DateFormatter;

        $this->assertSame('15/01/2026', $f->formatInput('2026-01-15'));
        $this->assertSame('fallback', $f->formatInput(null, 'fallback'));
        $this->assertSame('15 JAN 2026', $f->format('2026-01-15'));
        $this->assertSame('N/A', $f->format('2026-01-15', true));
        $this->assertSame('N/A', $f->format(null));
        $this->assertTrue($f->isNa('n/a'));
        $this->assertFalse($f->isNa(''));
        $this->assertSame('FJR, 15 JAN 2026', $f->createdByStamp('fjr', '2026-01-15'));
    }

    public function test_it_formats_multiline_optional_dates_and_preserves_na(): void
    {
        $f = new DateFormatter;

        $this->assertSame("15/01/2026\n02/02/2026\nN/A", $f->formatOptionalInput("2026-01-15\n2026-02-02\nN/A"));
        $this->assertSame('', $f->formatOptionalInput('N/A'));
        $this->assertSame("15 JAN 2026\nN/A", $f->formatOptional("2026-01-15\nN/A"));
        $this->assertSame('-', $f->formatOptional(''));
        $this->assertSame('N/A', $f->formatOptional('N/A'));
    }
}
