<?php

namespace App\Enums;

enum DocType: string
{
    case COOPERATION = 'COOPERATION';
    case COMPANY = 'COMPANY';
    case PRINCIPAL = 'PRINCIPAL';
    case DRAFTING_REVIEW = 'DRAFTING_REVIEW';

    public function title(): string
    {
        return match ($this) {
            self::COOPERATION => 'LOG OF COOPERATION AGREEMENT',
            self::COMPANY => 'ORIGINAL COMPANY DOCUMENT',
            self::PRINCIPAL => 'LOG OF PRINCIPAL DOCUMENT',
            self::DRAFTING_REVIEW => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS',
        };
    }

    public function shortTitle(): string
    {
        return match ($this) {
            self::COOPERATION => 'COOPERATION AGREEMENT',
            self::COMPANY => 'ORIGINAL COMPANY DOC',
            self::PRINCIPAL => 'PRINCIPAL DOCUMENT',
            self::DRAFTING_REVIEW => 'DRAFTING / REVIEW LOG',
        };
    }

    public function formNo(): string
    {
        return match ($this) {
            self::COOPERATION => 'MJG-FOR-LAC.12-001-03',
            self::COMPANY => 'MJG-FOR-LAC.12-001-04',
            self::PRINCIPAL => 'MJG-FOR-LAC.12-001-09',
            self::DRAFTING_REVIEW => 'MJG-FOR-LAC.12-001-02',
        };
    }

    public function badgeBg(): string
    {
        return match ($this) {
            self::COOPERATION => '#eff6ff',
            self::COMPANY => '#f0fdf4',
            self::PRINCIPAL => '#faf5ff',
            self::DRAFTING_REVIEW => '#fff7ed',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::COOPERATION => '#1e40af',
            self::COMPANY => '#166534',
            self::PRINCIPAL => '#6b21a8',
            self::DRAFTING_REVIEW => '#c2410c',
        };
    }

    public function badgeBorder(): string
    {
        return match ($this) {
            self::COOPERATION => '#bfdbfe',
            self::COMPANY => '#bbf7d0',
            self::PRINCIPAL => '#e9d5ff',
            self::DRAFTING_REVIEW => '#fed7aa',
        };
    }

    public function meta(): array
    {
        return [
            'code' => $this->value,
            'title' => $this->title(),
            'short_title' => $this->shortTitle(),
            'form_no' => $this->formNo(),
            'badge_bg' => $this->badgeBg(),
            'badge_color' => $this->badgeColor(),
            'badge_border' => $this->badgeBorder(),
        ];
    }
}
