<?php

namespace App\Enums;

enum NotificationMilestone: string
{
    case H90 = 'H-90';
    case H60 = 'H-60';
    case H30 = 'H-30';
    case H14 = 'H-14';
    case H7 = 'H-7';
    case H3 = 'H-3';
    case H1 = 'H-1';
    case H0 = 'H-0';

    public static function resolveForDays(int $days): ?self
    {
        return match (true) {
            $days === 0 => self::H0,
            $days >= 1 && $days <= 3 => self::H3,
            $days >= 4 && $days <= 7 => self::H7,
            $days >= 8 && $days <= 14 => self::H14,
            $days >= 15 && $days <= 30 => self::H30,
            $days >= 31 && $days <= 60 => self::H60,
            $days >= 61 && $days <= 90 => self::H90,
            default => null,
        };
    }

    public function notifColumn(): string
    {
        return match ($this) {
            self::H90 => 'notif_h90_sent_at',
            self::H60 => 'notif_h60_sent_at',
            self::H30 => 'notif_h30_sent_at',
            self::H14 => 'notif_h14_sent_at',
            self::H7 => 'notif_h7_sent_at',
            self::H3 => 'notif_h3_sent_at',
            self::H1 => 'notif_h1_sent_at',
            self::H0 => 'notif_h0_sent_at',
        };
    }
}
