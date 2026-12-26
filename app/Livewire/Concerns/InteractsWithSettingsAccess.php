<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait InteractsWithSettingsAccess
{
    protected const PROTECTED_ROLES = ['superadmin', 'admin', 'user'];

    protected function currentSettingsUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected function authorizeSettingsManagement(): ?User
    {
        $user = $this->currentSettingsUser();
        if (! $user) {
            $this->redirectRoute('login');

            return null;
        }

        if (! $user->can('manage-user-approvals')) {
            Toast::error('Akses ditolak. Pengaturan hanya dapat diakses oleh Superadmin.');
            $this->redirectRoute('documents.index');

            return null;
        }

        return $user;
    }

    protected function settingsRoleOptions(): array
    {
        return Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
        ])->all();
    }

    protected function permissionOptions(): array
    {
        return Permission::orderBy('name')->get(['id', 'name'])->map(fn (Permission $permission) => [
            'id' => $permission->id,
            'name' => $permission->name,
        ])->all();
    }

    protected function rolePayload(Role $role): array
    {
        $role->loadMissing(['permissions:id,name', 'users:id,uuid,nama_lengkap,kode_singkatan,email,role']);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_protected' => in_array($role->name, self::PROTECTED_ROLES, true),
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'users_count' => $role->users->count(),
            'users' => $role->users->map(fn (User $user) => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'nama_lengkap' => $user->nama_lengkap,
                'kode_singkatan' => $user->kode_singkatan,
                'email' => $user->email,
                'role' => $user->role,
            ])->values()->all(),
        ];
    }

    protected function permissionPayload(Permission $permission): array
    {
        $permission->loadMissing('roles:id,name');

        return [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
            'roles' => $permission->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values()->all(),
            'roles_count' => $permission->roles->count(),
        ];
    }
}
