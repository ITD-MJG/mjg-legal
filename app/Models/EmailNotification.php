<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailNotification extends Model
{
    use HasUuid;

    protected $table = 'email_notifications';

    public $timestamps = false;

    protected $fillable = [
        'agreement_id',
        'user_id',
        'recipient_email',
        'recipient_code',
        'tipe_notif',
        'days_remaining',
        'subject',
        'body_html',
        'status_kirim',
        'keterangan_status',
        'is_read',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'agreement_id' => 'integer',
            'user_id' => 'integer',
            'days_remaining' => 'integer',
            'is_read' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class, 'agreement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
