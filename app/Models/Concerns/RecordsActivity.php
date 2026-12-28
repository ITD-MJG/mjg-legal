<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** Records created/updated/deleted in the audit log. Secrets are masked by App\Actions\Audit\RecordActivity. */
trait RecordsActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->logExcept(['id', 'created_at', 'updated_at', ...$this->auditExcept()]);
    }

    /** @return list<string> */
    protected function auditExcept(): array
    {
        return [];
    }
}
