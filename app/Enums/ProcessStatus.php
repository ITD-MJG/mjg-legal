<?php

namespace App\Enums;

enum ProcessStatus: string
{
    case PENGAJUAN = 'PENGAJUAN';
    case BERJALAN = 'BERJALAN';
    case SELESAI = 'SELESAI';
    case CANCELED = 'CANCELED';

    public function label(): string
    {
        return match ($this) {
            self::PENGAJUAN => 'Submission',
            self::BERJALAN => 'In Progress',
            self::SELESAI => 'Completed',
            self::CANCELED => 'Canceled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENGAJUAN => 'badge-pengajuan',
            self::BERJALAN => 'badge-berjalan',
            self::SELESAI => 'badge-selesai',
            self::CANCELED => 'badge-canceled',
        };
    }

    public function meta(): array
    {
        return match ($this) {
            self::PENGAJUAN => [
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
            self::BERJALAN => [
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
            self::SELESAI => [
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
            self::CANCELED => [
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
        };
    }
}
