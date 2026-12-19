<?php

namespace App\Enums;

enum UserRole: string
{
    case superadmin = 'superadmin';
    case admin = 'admin';
    case user = 'user';

    public function isPrivileged(): bool
    {
        return $this === self::superadmin || $this === self::admin;
    }
}
