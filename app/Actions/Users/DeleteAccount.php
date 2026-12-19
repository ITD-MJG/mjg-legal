<?php

namespace App\Actions\Users;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\NotificationRecipient;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    public function execute(User $target, User $actor): void
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        if ($target->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => ['You cannot delete your own currently active account.'],
            ]);
        }

        DB::transaction(function () use ($target, $actor): void {
            Agreement::where('created_by_user_id', $target->id)->update(['created_by_user_id' => $actor->id]);
            AgreementHistory::where('user_id', $target->id)->update(['user_id' => $actor->id]);
            NotificationRecipient::where('added_by_user_id', $target->id)->update(['added_by_user_id' => $actor->id]);
            $target->delete();
        });
    }
}
