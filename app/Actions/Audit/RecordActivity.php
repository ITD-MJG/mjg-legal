<?php

namespace App\Actions\Audit;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\LogActivityAction;

/** Runs before every audit row is saved: masks secrets and snapshots the subject and causer names. */
class RecordActivity extends LogActivityAction
{
    private const SECRETS = ['password', 'smtp_password'];

    protected function beforeActivityLogged(Model $activity): void
    {
        parent::beforeActivityLogged($activity);

        if ($activity->attribute_changes !== null) {
            $changes = $activity->attribute_changes->toArray();
            foreach (['attributes', 'old'] as $set) {
                foreach (self::SECRETS as $key) {
                    if (isset($changes[$set][$key])) {
                        $changes[$set][$key] = '••••••';
                    }
                }
            }
            $activity->attribute_changes = collect($changes);
        }

        // Names stay readable after the record or the account is deleted.
        if ($activity->subject) {
            $activity->description = Audit::label($activity->subject);
        }

        if ($activity->causer) {
            $activity->properties = collect($activity->properties)->put('causer', $activity->causer->nama_lengkap);
        }
    }
}
