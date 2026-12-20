<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, HasUuid, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama_lengkap',
        'kode_singkatan',
        'email',
        'password',
        'departemen_default',
        'allowed_departments',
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

    public function allowedDepartments(): array
    {
        if ($this->isPrivileged()) {
            return ['ALL'];
        }

        $rawAllowed = $this->allowed_departments;
        if ($rawAllowed !== null && trim((string) $rawAllowed) !== '') {
            $trimmed = strtoupper(trim((string) $rawAllowed));
            if ($trimmed === 'NONE') {
                return [];
            }

            return array_values(array_filter(array_map('trim', explode(',', $trimmed))));
        }

        $defaultDept = strtoupper(trim((string) ($this->departemen_default ?? '')));
        if ($defaultDept === '' || $defaultDept === 'NONE') {
            return [];
        }
        if ($defaultDept === 'ALL') {
            return ['ALL'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $defaultDept))));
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
