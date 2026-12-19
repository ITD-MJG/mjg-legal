<?php

namespace Tests\Unit;

use App\Enums\AccountStatus;
use App\Enums\DocType;
use App\Enums\ExpiryBand;
use App\Enums\HistoryAction;
use App\Enums\NotificationMilestone;
use App\Enums\ProcessStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public function test_doc_type_metadata_matches_legacy_values(): void
    {
        $expected = [
            'COOPERATION' => [
                'code' => 'COOPERATION',
                'title' => 'LOG OF COOPERATION AGREEMENT',
                'short_title' => 'COOPERATION AGREEMENT',
                'form_no' => 'MJG-FOR-LAC.12-001-03',
                'badge_bg' => '#eff6ff',
                'badge_color' => '#1e40af',
                'badge_border' => '#bfdbfe',
            ],
            'COMPANY' => [
                'code' => 'COMPANY',
                'title' => 'ORIGINAL COMPANY DOCUMENT',
                'short_title' => 'ORIGINAL COMPANY DOC',
                'form_no' => 'MJG-FOR-LAC.12-001-04',
                'badge_bg' => '#f0fdf4',
                'badge_color' => '#166534',
                'badge_border' => '#bbf7d0',
            ],
            'PRINCIPAL' => [
                'code' => 'PRINCIPAL',
                'title' => 'LOG OF PRINCIPAL DOCUMENT',
                'short_title' => 'PRINCIPAL DOCUMENT',
                'form_no' => 'MJG-FOR-LAC.12-001-09',
                'badge_bg' => '#faf5ff',
                'badge_color' => '#6b21a8',
                'badge_border' => '#e9d5ff',
            ],
            'DRAFTING_REVIEW' => [
                'code' => 'DRAFTING_REVIEW',
                'title' => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS',
                'short_title' => 'DRAFTING / REVIEW LOG',
                'form_no' => 'MJG-FOR-LAC.12-001-02',
                'badge_bg' => '#fff7ed',
                'badge_color' => '#c2410c',
                'badge_border' => '#fed7aa',
            ],
        ];

        foreach ($expected as $value => $meta) {
            $type = DocType::from($value);

            $this->assertSame($meta['title'], $type->title());
            $this->assertSame($meta['short_title'], $type->shortTitle());
            $this->assertSame($meta['form_no'], $type->formNo());
            $this->assertSame($meta['badge_bg'], $type->badgeBg());
            $this->assertSame($meta['badge_color'], $type->badgeColor());
            $this->assertSame($meta['badge_border'], $type->badgeBorder());
            $this->assertSame($meta, $type->meta());
        }
    }

    public function test_process_status_metadata_matches_legacy_values(): void
    {
        $expected = [
            'PENGAJUAN' => [
                'code' => 'PENGAJUAN',
                'label' => 'Submission',
                'badge_class' => 'badge-pengajuan',
                'badge_bg' => '#fffbeb',
                'badge_color' => '#b45309',
                'badge_border' => '#fde68a',
                'icon' => 'fas fa-file-signature',
                'icon_static' => 'fas fa-file-signature',
                'btn_class' => 'btn-outline-warning text-dark',
                'btn_active_class' => 'btn-warning text-dark fw-bold',
            ],
            'BERJALAN' => [
                'code' => 'BERJALAN',
                'label' => 'In Progress',
                'badge_class' => 'badge-berjalan',
                'badge_bg' => '#eff6ff',
                'badge_color' => '#1d4ed8',
                'badge_border' => '#bfdbfe',
                'icon' => 'fas fa-spinner',
                'icon_static' => 'fas fa-play-circle',
                'btn_class' => 'btn-outline-primary',
                'btn_active_class' => 'btn-primary text-white fw-bold',
            ],
            'SELESAI' => [
                'code' => 'SELESAI',
                'label' => 'Completed',
                'badge_class' => 'badge-selesai',
                'badge_bg' => '#f0fdf4',
                'badge_color' => '#15803d',
                'badge_border' => '#bbf7d0',
                'icon' => 'fas fa-check-circle',
                'icon_static' => 'fas fa-check-circle',
                'btn_class' => 'btn-outline-success',
                'btn_active_class' => 'btn-success text-white fw-bold',
            ],
            'CANCELED' => [
                'code' => 'CANCELED',
                'label' => 'Canceled',
                'badge_class' => 'badge-canceled',
                'badge_bg' => '#f5f3ff',
                'badge_color' => '#6d28d9',
                'badge_border' => '#ddd6fe',
                'icon' => 'fas fa-ban',
                'icon_static' => 'fas fa-ban',
                'btn_class' => 'btn-outline-purple',
                'btn_active_class' => 'btn-purple text-white fw-bold',
            ],
        ];

        foreach ($expected as $value => $meta) {
            $status = ProcessStatus::from($value);

            $this->assertSame($meta['label'], $status->label());
            $this->assertSame($meta['badge_class'], $status->badgeClass());
            $this->assertSame($meta, $status->meta());
        }
    }

    public function test_expiry_band_matches_legacy_ranges(): void
    {
        $this->assertTrue(ExpiryBand::ALL->matches(-10, false));
        $this->assertTrue(ExpiryBand::ALL->matches(9999, true));

        $this->assertTrue(ExpiryBand::EXPIRED->matches(-1, false));
        $this->assertFalse(ExpiryBand::EXPIRED->matches(0, false));
        $this->assertFalse(ExpiryBand::EXPIRED->matches(-1, true));

        $this->assertTrue(ExpiryBand::H90_60->matches(31, false));
        $this->assertTrue(ExpiryBand::H90_60->matches(90, false));
        $this->assertFalse(ExpiryBand::H90_60->matches(30, false));
        $this->assertFalse(ExpiryBand::H90_60->matches(91, false));
        $this->assertFalse(ExpiryBand::H90_60->matches(60, true));

        $this->assertTrue(ExpiryBand::H30_14->matches(8, false));
        $this->assertTrue(ExpiryBand::H30_14->matches(30, false));
        $this->assertFalse(ExpiryBand::H30_14->matches(7, false));
        $this->assertFalse(ExpiryBand::H30_14->matches(31, false));

        $this->assertTrue(ExpiryBand::H7_3->matches(0, false));
        $this->assertTrue(ExpiryBand::H7_3->matches(7, false));
        $this->assertFalse(ExpiryBand::H7_3->matches(-1, false));
        $this->assertFalse(ExpiryBand::H7_3->matches(8, false));

        $this->assertTrue(ExpiryBand::DEADLINE_ALL->matches(0, false));
        $this->assertTrue(ExpiryBand::DEADLINE_ALL->matches(90, false));
        $this->assertFalse(ExpiryBand::DEADLINE_ALL->matches(-1, false));
        $this->assertFalse(ExpiryBand::DEADLINE_ALL->matches(91, false));

        $this->assertTrue(ExpiryBand::ACTIVE->matches(0, true));
        $this->assertTrue(ExpiryBand::ACTIVE->matches(91, false));
        $this->assertFalse(ExpiryBand::ACTIVE->matches(90, false));
        $this->assertFalse(ExpiryBand::ACTIVE->matches(0, false));
    }

    public function test_notification_milestone_boundaries_and_columns(): void
    {
        $this->assertNull(NotificationMilestone::resolveForDays(-1));
        $this->assertSame(NotificationMilestone::H0, NotificationMilestone::resolveForDays(0));
        $this->assertSame(NotificationMilestone::H3, NotificationMilestone::resolveForDays(1));
        $this->assertSame(NotificationMilestone::H3, NotificationMilestone::resolveForDays(3));
        $this->assertSame(NotificationMilestone::H7, NotificationMilestone::resolveForDays(4));
        $this->assertSame(NotificationMilestone::H7, NotificationMilestone::resolveForDays(7));
        $this->assertSame(NotificationMilestone::H14, NotificationMilestone::resolveForDays(8));
        $this->assertSame(NotificationMilestone::H14, NotificationMilestone::resolveForDays(14));
        $this->assertSame(NotificationMilestone::H30, NotificationMilestone::resolveForDays(15));
        $this->assertSame(NotificationMilestone::H30, NotificationMilestone::resolveForDays(30));
        $this->assertSame(NotificationMilestone::H60, NotificationMilestone::resolveForDays(31));
        $this->assertSame(NotificationMilestone::H60, NotificationMilestone::resolveForDays(60));
        $this->assertSame(NotificationMilestone::H90, NotificationMilestone::resolveForDays(61));
        $this->assertSame(NotificationMilestone::H90, NotificationMilestone::resolveForDays(90));
        $this->assertNull(NotificationMilestone::resolveForDays(91));

        $this->assertSame('notif_h90_sent_at', NotificationMilestone::H90->notifColumn());
        $this->assertSame('notif_h60_sent_at', NotificationMilestone::H60->notifColumn());
        $this->assertSame('notif_h30_sent_at', NotificationMilestone::H30->notifColumn());
        $this->assertSame('notif_h14_sent_at', NotificationMilestone::H14->notifColumn());
        $this->assertSame('notif_h7_sent_at', NotificationMilestone::H7->notifColumn());
        $this->assertSame('notif_h3_sent_at', NotificationMilestone::H3->notifColumn());
        $this->assertSame('notif_h1_sent_at', NotificationMilestone::H1->notifColumn());
        $this->assertSame('notif_h0_sent_at', NotificationMilestone::H0->notifColumn());
    }

    public function test_user_role_privileged_and_remaining_enum_values(): void
    {
        $this->assertTrue(UserRole::superadmin->isPrivileged());
        $this->assertTrue(UserRole::admin->isPrivileged());
        $this->assertFalse(UserRole::user->isPrivileged());

        $this->assertSame(['pending', 'approved', 'rejected'], array_column(AccountStatus::cases(), 'value'));
        $this->assertSame([
            'CREATE',
            'EDIT',
            'ADD_NOTE',
            'UPDATE_DATES',
            'FILL_DOC_NO',
            'STATUS_PENGAJUAN',
            'STATUS_BERJALAN',
            'STATUS_SELESAI',
            'STATUS_CANCELED',
        ], array_column(HistoryAction::cases(), 'value'));
    }
}
