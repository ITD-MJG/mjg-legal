<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Auth\Access\AuthorizationException;

class ApproveAccount
{
    public function __construct(
        private NotificationDispatcher $notifications,
        private DeadlineScanner $scanner
    ) {}

    public function execute(User $target, User $actor): void
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        $target->update(['status' => 'approved']);

        try {
            $this->notifications->sendAccountApprovedNotification($target);
            cache()->forget('medquest_last_auto_notify');
            $this->scanner->run(true);
        } catch (\Throwable) {
        }
    }
}
