<?php

namespace App\Actions\Users;

use App\Models\NotificationRecipient;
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
            if (! empty($target->email) && filter_var($target->email, FILTER_VALIDATE_EMAIL)) {
                $dept = strtoupper(trim((string) ($target->departemen_default ?: 'ALL'))) ?: 'ALL';
                NotificationRecipient::firstOrCreate(
                    ['email' => strtolower(trim((string) $target->email)), 'department' => $dept],
                    [
                        'label' => $target->nama_lengkap.' ('.strtoupper((string) $target->kode_singkatan).')',
                        'is_active' => true,
                        'added_by_user_id' => $actor->id ?: $target->id,
                    ]
                );
            }

            $this->notifications->sendAccountApprovedNotification($target);
            cache()->forget('medquest_last_auto_notify');
            $this->scanner->run(true);
        } catch (\Throwable) {
        }
    }
}
