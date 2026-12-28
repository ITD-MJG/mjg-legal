<?php

namespace App\Support;

use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\SmtpSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Audit
{
    public const EVENTS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
    ];

    public const SUBJECTS = [
        Agreement::class => 'Dokumen',
        User::class => 'Pengguna',
        Company::class => 'Perusahaan',
        Department::class => 'Departemen',
        DocumentType::class => 'Jenis dokumen',
        SmtpSetting::class => 'Pengaturan SMTP',
        Role::class => 'Peran',
        Permission::class => 'Hak Akses',
    ];

    public static function label(Model $subject): string
    {
        $attributes = $subject->getAttributes();
        foreach (['document_number', 'document_title', 'nama_lengkap', 'nama_company', 'nama_dept', 'title', 'name', 'smtp_host'] as $key) {
            $value = trim((string) ($attributes[$key] ?? ''));
            if ($value !== '' && $value !== 'N/A') {
                return $value;
            }
        }

        return '#'.$subject->getKey();
    }

    /**
     * Spatie's Role and Permission models cannot use the RecordsActivity trait.
     *
     * @param  class-string<Model>  $model
     */
    public static function watch(string $model): void
    {
        $model::created(fn (Model $record) => self::record($record, 'created', ['attributes' => ['name' => $record->name]]));
        $model::updated(function (Model $record): void {
            if ($record->wasChanged('name')) {
                self::record($record, 'updated', [
                    'old' => ['name' => $record->getOriginal('name')],
                    'attributes' => ['name' => $record->name],
                ]);
            }
        });
        $model::deleted(fn (Model $record) => self::record($record, 'deleted', ['old' => ['name' => $record->name]]));
    }

    /** Pivot syncs fire no model events, so callers pass the names before and after. */
    public static function relation(Model $subject, string $relation, array $old, array $new): void
    {
        sort($old);
        $new = array_values(array_unique($new));
        sort($new);

        if ($old !== $new) {
            self::record($subject, 'updated', ['old' => [$relation => $old], 'attributes' => [$relation => $new]]);
        }
    }

    private static function record(Model $subject, string $event, array $changes): void
    {
        activity()->performedOn($subject)->event($event)->withChanges($changes)->log($event);
    }
}
