<?php

namespace App\Enums;

enum ExpiryBand: string
{
    case ALL = 'all';
    case EXPIRED = 'expired';
    case H90_60 = 'h90_60';
    case H30_14 = 'h30_14';
    case H7_3 = 'h7_3';
    case DEADLINE_ALL = 'deadline_all';
    case ACTIVE = 'active';
    case SAFE = 'safe';
    case URGENT = 'urgent';

    public function matches(int $days, bool $isNa): bool
    {
        return match ($this) {
            self::ALL => true,
            self::EXPIRED => ! $isNa && $days < 0,
            self::H90_60 => ! $isNa && $days >= 31 && $days <= 90,
            self::H30_14 => ! $isNa && $days >= 8 && $days <= 30,
            self::H7_3 => ! $isNa && $days >= 0 && $days <= 7,
            self::DEADLINE_ALL => ! $isNa && $days >= 0 && $days <= 90,
            self::ACTIVE => $isNa || $days > 90,
            self::SAFE => $isNa || $days >= 0,
            self::URGENT => ! $isNa && $days >= 0 && $days <= 14,
        };
    }
}
