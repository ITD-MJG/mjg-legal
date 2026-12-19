<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class RejectAccount
{
    public function execute(User $target, User $actor): void
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        $target->update(['status' => 'rejected']);
    }
}
