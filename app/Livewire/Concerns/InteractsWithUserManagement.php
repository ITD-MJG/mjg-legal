<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

trait InteractsWithUserManagement
{
    protected const USER_STATUSES = ['approved', 'pending', 'rejected'];

    protected function currentManagementUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected function authorizeUserManagement(): ?User
    {
        $user = $this->currentManagementUser();
        if (! $user) {
            $this->redirectRoute('login');

            return null;
        }

        if (! $user->can('manage-user-approvals')) {
            Toast::error('Access denied. Settings can only be accessed by a Superadmin.');
            $this->redirectRoute('documents.index');

            return null;
        }

        return $user;
    }

    protected function roleOptions(): array
    {
        return Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
        ])->all();
    }

    protected function userPayload(User $user): array
    {
        $user->loadMissing('roles:id,name', 'roles.permissions:id,name');
        $permissions = $user->roles
            ->flatMap(fn (Role $role) => $role->permissions)
            ->unique('id')
            ->sortBy('name')
            ->values();

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'nama_lengkap' => $user->nama_lengkap,
            'kode_singkatan' => $user->kode_singkatan,
            'email' => $user->email,
            'departemen_default' => $user->departemen_default,
            'allowed_departments' => $user->allowed_departments,
            'role' => $user->role,
            'status' => $user->status,
            'roles' => $user->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values()->all(),
            'permissions' => $permissions->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])->values()->all(),
            'permissions_count' => $permissions->count(),
        ];
    }
}
