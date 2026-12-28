<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasUuid;
    use RecordsActivity;

    protected $table = 'departments';

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'kode_dept',
        'nama_dept',
        'deskripsi',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'department', 'kode_dept');
    }
}
