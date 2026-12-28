<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

class SmtpSetting extends Model
{
    use HasUuid;
    use RecordsActivity;

    protected $table = 'smtp_settings';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id',
        'smtp_enabled',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'sender_name',
        'sender_email',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'smtp_enabled' => 'boolean',
            'smtp_port' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
