<?php

namespace App\Actions\Notifications;

use App\Models\EmailNotification;
use App\Models\User;

class ClearLogs
{
    public function execute(User $actor): void
    {
        $query = EmailNotification::query();
        if (! $actor->can('clear-all-notification-logs')) {
            $query->where(function ($q) use ($actor) {
                $q->where('user_id', $actor->id)->orWhere('recipient_code', strtoupper((string) $actor->kode_singkatan));
            });
        }
        $query->delete();
    }
}
