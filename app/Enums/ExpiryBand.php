<?php

namespace App\Enums;

enum ExpiryBand: string
{
    case ALL = 'all';
    case EXPIRED = 'expired';
    case DEADLINE = 'deadline';
    case SAFE = 'safe';
    case URGENT = 'urgent';

    public function matches(int $days, bool $isNa): bool
    {
        return match ($this) {
            self::ALL => true,
            self::EXPIRED => ! $isNa && $days < 0,
            self::DEADLINE => ! $isNa && $days >= 15 && $days <= 90,
            self::SAFE => $isNa || $days > 90,
            self::URGENT => ! $isNa && $days >= 0 && $days <= 14,
        };
    }
}
