<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, HasUuid, Notifiable, RecordsActivity;

    protected $table = 'users';

    public const DEFAULT_PASSWORD = 'Legal2026!';

    protected $fillable = [
        'nama_lengkap',
        'kode_singkatan',
        'email',
        'password',
        'departemen_default',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AgreementHistory::class, 'user_id');
    }

    public function isPrivileged(): bool
    {
        return $this->hasAnyRole(['superadmin', 'admin']);
    }

    public function isStrictSuperadmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function allowedDocTypes(): array
    {
        $codes = DocumentType::active()->orderBy('id')->pluck('code')->all();

        if ($this->isPrivileged()) {
            return $codes;
        }

        return array_values(array_filter(
            $codes,
            fn (string $code) => $code !== DocumentType::DRAFTING_REVIEW
        ));
    }

    public function isSuperadmin(): bool
    {
        return $this->isPrivileged();
    }
}
