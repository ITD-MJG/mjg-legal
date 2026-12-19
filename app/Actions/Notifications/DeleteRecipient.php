<?php

namespace App\Actions\Notifications;

use App\Models\NotificationRecipient;

class DeleteRecipient
{
    public function execute(NotificationRecipient $recipient): void
    {
        $recipient->delete();
    }
}
