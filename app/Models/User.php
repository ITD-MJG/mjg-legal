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

    /** Active document types this user may see. */
    public function allowedDocTypes(): array
    {
        $codes = DocumentType::active()->orderBy('id')->pluck('code')->all();

        if ($this->checkPermissionTo('view-drafting-reviews')) {
            return $codes;
        }

        return array_values(array_diff($codes, [DocumentType::DRAFTING_REVIEW]));
    }

    /** Active document types this user may add records of, e.g. through import. */
    public function creatableDocTypes(): array
    {
        if ($this->checkPermissionTo('create-drafting-reviews')) {
            return $this->allowedDocTypes();
        }

        return array_values(array_diff($this->allowedDocTypes(), [DocumentType::DRAFTING_REVIEW]));
    }

    public function isSuperadmin(): bool
    {
        return $this->isPrivileged();
    }
}
