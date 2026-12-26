<?php

namespace Tests\Unit;

use App\Enums\ExpiryBand;
use App\Services\Agreements\ExpiryCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ExpiryCalculatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-06-01');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_days_until_expiry_is_signed_and_handles_invalid(): void
    {
        $c = new ExpiryCalculator;

        $this->assertSame(10, $c->daysUntilExpiry('2026-06-11'));
        $this->assertSame(-1, $c->daysUntilExpiry('2026-05-31'));
        $this->assertSame(0, $c->daysUntilExpiry('2026-06-01'));
        $this->assertSame(9999, $c->daysUntilExpiry(null));
        $this->assertSame(9999, $c->daysUntilExpiry('N/A'));
    }

    public function test_expiry_info_labels_and_tiers_for_every_boundary(): void
    {
        $c = new ExpiryCalculator;

        $na = $c->expiryInfo(null, true);
        $this->assertSame('active', $na['status']);
        $this->assertSame('row-active', $na['row_class']);
        $this->assertSame('badge-active', $na['badge_class']);
        $this->assertSame('Permanen / tanpa kedaluwarsa (N/A)', $na['label']);
        $this->assertSame('N/A (Aktif)', $na['short_label']);
        $this->assertSame('N/A', $na['next_stage']);
        $this->assertSame(9999, $na['days']);

        $expired = $c->expiryInfo('2026-05-31', false);
        $this->assertSame('expired', $expired['status']);
        $this->assertSame('row-expired', $expired['row_class']);
        $this->assertSame('Kedaluwarsa (1 hari lalu)', $expired['label']);
        $this->assertSame('Kedaluwarsa (1 hari lalu)', $expired['short_label']);
        $this->assertSame('Kedaluwarsa', $expired['next_stage']);
        $this->assertSame(-1, $expired['days']);
    }

    public function test_expiry_info_matches_warning_ranges(): void
    {
        $c = new ExpiryCalculator;

        $this->assertSame('Kedaluwarsa hari ini! ⚠️', $c->expiryInfo('2026-06-01', false)['label']);
        $this->assertSame('row-urgent', $c->expiryInfo('2026-06-01', false)['row_class']);
        $this->assertSame('Mendesak: sisa 3 hari ⚠️', $c->expiryInfo('2026-06-04', false)['label']);
        $this->assertSame('row-urgent', $c->expiryInfo('2026-06-04', false)['row_class']);
        $this->assertSame('Sisa 7 hari', $c->expiryInfo('2026-06-05', false)['next_stage']);
        $this->assertSame('Segera kedaluwarsa (sisa 4 hari)', $c->expiryInfo('2026-06-05', false)['label']);
        $this->assertSame('row-urgent', $c->expiryInfo('2026-06-05', false)['row_class']);
        $this->assertSame('Sisa 14 hari', $c->expiryInfo('2026-06-15', false)['next_stage']);
        $this->assertSame('row-urgent', $c->expiryInfo('2026-06-15', false)['row_class']);
        $this->assertSame('Sisa 30 hari', $c->expiryInfo('2026-06-29', false)['next_stage']);
        $this->assertSame('Sisa 60 hari', $c->expiryInfo('2026-07-30', false)['next_stage']);
        $this->assertSame('Sisa 90 hari', $c->expiryInfo('2026-08-30', false)['next_stage']);
        $this->assertSame('row-warning-soft', $c->expiryInfo('2026-06-29', false)['row_class']);
        $this->assertSame('row-warning-soft', $c->expiryInfo('2026-08-30', false)['row_class']);
        $this->assertSame('active', $c->expiryInfo('2026-09-01', false)['status']);
        $this->assertSame('row-active', $c->expiryInfo('2026-09-01', false)['row_class']);
        $this->assertSame('Sisa 92 hari', $c->expiryInfo('2026-09-01', false)['label']);
        $this->assertSame('Sisa 92 hari', $c->expiryInfo('2026-09-01', false)['short_label']);
        $this->assertSame('Aman', $c->expiryInfo('2026-09-01', false)['next_stage']);
    }

    public function test_deadline_schedule_states_and_sent_flags(): void
    {
        $c = new ExpiryCalculator;

        $this->assertSame([], $c->deadlineSchedule('2026-08-30', ['expiry_date_na' => true]));
        $this->assertSame([], $c->deadlineSchedule(null, []));

        $schedule = $c->deadlineSchedule('2026-08-30', ['notif_h90_sent_at' => '2026-06-01 10:00:00']);
        $this->assertCount(7, $schedule);
        $this->assertSame('H-90', $schedule['H-90']['code']);
        $this->assertSame('2026-06-01', $schedule['H-90']['date_ymd']);
        $this->assertSame('01 Jun 2026', $schedule['H-90']['date_text']);
        $this->assertSame('today', $schedule['H-90']['state']);
        $this->assertTrue($schedule['H-90']['is_sent']);
        $this->assertSame('2026-06-01 10:00:00', $schedule['H-90']['sent_at']);
        $this->assertSame('upcoming', $schedule['H-0']['state']);
        $this->assertFalse($schedule['H-0']['is_sent']);
    }

    public function test_expiry_band_matches_ranges(): void
    {
        $this->assertTrue(ExpiryBand::ALL->matches(-5, true));
        $this->assertTrue(ExpiryBand::EXPIRED->matches(-1, false));
        $this->assertFalse(ExpiryBand::EXPIRED->matches(0, false));
        $this->assertTrue(ExpiryBand::H90_60->matches(90, false));
        $this->assertFalse(ExpiryBand::H90_60->matches(91, false));
        $this->assertTrue(ExpiryBand::H30_14->matches(8, false));
        $this->assertTrue(ExpiryBand::H7_3->matches(0, false));
        $this->assertTrue(ExpiryBand::DEADLINE_ALL->matches(90, false));
        $this->assertFalse(ExpiryBand::DEADLINE_ALL->matches(-1, false));
        $this->assertTrue(ExpiryBand::ACTIVE->matches(0, true));
        $this->assertTrue(ExpiryBand::ACTIVE->matches(91, false));
        $this->assertFalse(ExpiryBand::ACTIVE->matches(90, false));
    }
}
