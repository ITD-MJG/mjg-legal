<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementHistory extends Model
{
    protected $table = 'agreement_histories';

    public $timestamps = false;

    protected $fillable = [
        'agreement_id',
        'user_id',
        'kode_singkatan',
        'tanggal_input',
        'catatan',
        'aksi',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'agreement_id' => 'integer',
            'user_id' => 'integer',
            'created_at' => 'datetime',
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
