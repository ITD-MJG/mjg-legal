<?php

namespace App\Enums;

enum AccountStatus: string
{
    case pending = 'pending';
    case approved = 'approved';
    case rejected = 'rejected';
}
