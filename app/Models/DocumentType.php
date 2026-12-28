<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    use HasUuid;
    use RecordsActivity;

    public const COOPERATION = 'COOPERATION';

    public const COMPANY = 'COMPANY';

    public const PRINCIPAL = 'PRINCIPAL';

    public const DRAFTING_REVIEW = 'DRAFTING_REVIEW';

    protected $fillable = ['code', 'title', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function setCodeAttribute(mixed $value): void
    {
        $this->attributes['code'] = strtoupper(trim((string) $value));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'doc_type', 'code');
    }
}
