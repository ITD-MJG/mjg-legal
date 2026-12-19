<?php

namespace App\Actions\Notifications;

use App\Models\NotificationRecipient;

class ToggleRecipient
{
    public function execute(NotificationRecipient $recipient): bool
    {
        $new = ! $recipient->is_active;
        $recipient->update(['is_active' => $new]);

        return (bool) $new;
    }
}
