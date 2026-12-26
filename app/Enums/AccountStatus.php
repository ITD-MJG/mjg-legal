<?php

namespace App\Enums;

enum AccountStatus: string
{
    case pending = 'pending';
    case approved = 'approved';
    case rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::pending => 'Menunggu',
            self::approved => 'Disetujui',
            self::rejected => 'Ditolak',
        };
    }
}
