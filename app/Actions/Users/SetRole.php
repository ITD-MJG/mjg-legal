<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Permission\PermissionRegistrar;

class SetRole
{
    public function execute(User $target, string $rawRole, User $actor): string
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        $rawRole = strtolower(trim($rawRole));
        $validRoles = $actor->can('manage-user-approvals') ? ['superadmin', 'admin'] : ['admin'];
        $newRole = in_array($rawRole, $validRoles, true) ? $rawRole : 'admin';

        $target->update(['role' => $newRole, 'departemen_default' => 'ALL']);
        $target->syncRoles([$newRole]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $newRole;
    }
}
