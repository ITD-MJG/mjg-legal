<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manageAccounts(User $user): bool
    {
        return $user->checkPermissionTo('manage-user-approvals');
    }

    public function delete(User $user, User $target): bool
    {
        return $this->manageAccounts($user) && (int) $user->id !== (int) $target->id;
    }

    public function setRole(User $user, User $target): bool
    {
        return $this->manageAccounts($user);
    }

    public function updateDepartments(User $user, User $target): bool
    {
        return $this->manageAccounts($user);
    }
}
